<?php

namespace App\Services;

use App\Enums\ClusterLabel;
use App\Exceptions\ClusteringException;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use Illuminate\Support\Facades\DB;

class KMeansService
{
    public const int K = 3;

    public const int MAX_ITERATIONS = 300;

    /**
     * @return array{sold_products: int, distinct_points: int, can_run: bool}
     */
    public function inspectPeriod(string $startDate, string $endDate): array
    {
        $rows = $this->aggregateSales($startDate, $endDate);

        if ($rows === []) {
            return [
                'sold_products' => 0,
                'distinct_points' => 0,
                'can_run' => false,
            ];
        }

        $distinctKeys = [];

        foreach ($rows as $row) {
            $key = sprintf('%d|%d|%d', $row['total_quantity'], $row['frequency'], $row['revenue']);
            $distinctKeys[$key] = true;
        }

        $distinctCount = count($distinctKeys);

        return [
            'sold_products' => count($rows),
            'distinct_points' => $distinctCount,
            'can_run' => $distinctCount >= self::K,
        ];
    }

    public function run(string $startDate, string $endDate): ClusteringRun
    {
        $rows = $this->aggregateSales($startDate, $endDate);

        if ($rows === []) {
            throw new ClusteringException('Belum ada data penjualan pada periode yang dipilih.');
        }

        $output = $this->clusterDataset($rows);

        return DB::transaction(function () use ($startDate, $endDate, $output): ClusteringRun {
            $run = ClusteringRun::query()->create([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'k' => self::K,
                'iterations' => $output['iterations'],
                'scaling_params' => $output['scaling_params'],
                'centroids' => $output['centroids'],
            ]);

            $now = now();
            $resultPayloads = array_map(
                fn (array $item): array => [
                    'clustering_run_id' => $run->id,
                    'product_id' => $item['product_id'],
                    'total_quantity' => $item['total_quantity'],
                    'frequency' => $item['frequency'],
                    'revenue' => $item['revenue'],
                    'normalized_values' => json_encode($item['normalized_values'], JSON_THROW_ON_ERROR),
                    'cluster' => $item['cluster'],
                    'label' => $item['label']->value,
                    'is_valid' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $output['items'],
            );

            ClusteringResult::query()->insert($resultPayloads);

            return $run;
        });
    }

    /**
     * @param  array<int, array{product_id: int, product_code: string, total_quantity: int, frequency: int, revenue: int}>  $rows
     * @return array{
     *     iterations: int,
     *     scaling_params: array<string, array{min: float, max: float}>,
     *     initial_centroids: array<int, array<int, float>>,
     *     centroids: array<int, array{cluster: int, label: string, coordinates: array<int, float>, mean_score: float}>,
     *     items: array<int, array{
     *         product_id: int,
     *         product_code: string,
     *         total_quantity: int,
     *         frequency: int,
     *         revenue: int,
     *         normalized_values: array<int, float>,
     *         cluster: int,
     *         label: ClusterLabel
     *     }>
     * }
     */
    public function clusterDataset(array $rows): array
    {
        if (count($rows) < self::K) {
            throw new ClusteringException(
                'Barang yang terjual kurang dari 3. Minimal perlu 3 barang dengan penjualan berbeda untuk mengelompokkan barang.'
            );
        }

        $logged = array_map(
            fn (array $row): array => [
                'product_id' => (int) $row['product_id'],
                'product_code' => (string) $row['product_code'],
                'total_quantity' => (int) $row['total_quantity'],
                'frequency' => (int) $row['frequency'],
                'revenue' => (int) $row['revenue'],
                'log_values' => [
                    log1p((float) $row['total_quantity']),
                    log1p((float) $row['frequency']),
                    log1p((float) $row['revenue']),
                ],
            ],
            $rows,
        );

        $featureNames = ['total_quantity', 'frequency', 'revenue'];
        $scalingParams = [];

        foreach ($featureNames as $axis => $name) {
            $column = array_map(fn (array $item): float => $item['log_values'][$axis], $logged);
            $scalingParams[$name] = [
                'min' => min($column),
                'max' => max($column),
            ];
        }

        // Normalize log1p features via Min-Max to [0, 1]; identical min and max maps to 0.
        $items = [];
        $distinctKeys = [];

        foreach ($logged as $item) {
            $normalized = [];

            foreach ($featureNames as $axis => $name) {
                $min = $scalingParams[$name]['min'];
                $max = $scalingParams[$name]['max'];
                $range = $max - $min;
                $normalized[$axis] = $range > 0.0
                    ? ($item['log_values'][$axis] - $min) / $range
                    : 0.0;
            }

            $key = $this->pointKey($normalized);
            $distinctKeys[$key] = true;

            $items[] = [
                'product_id' => $item['product_id'],
                'product_code' => $item['product_code'],
                'total_quantity' => $item['total_quantity'],
                'frequency' => $item['frequency'],
                'revenue' => $item['revenue'],
                'normalized_values' => $normalized,
                'mean_score' => ($normalized[0] + $normalized[1] + $normalized[2]) / 3.0,
                'point_key' => $key,
            ];
        }

        if (count($distinctKeys) < self::K) {
            throw new ClusteringException(
                'Pada periode ini baru ada '.count($distinctKeys).' pola penjualan berbeda. Minimal perlu 3 barang dengan penjualan berbeda untuk mengelompokkan barang.'
            );
        }

        // Deterministic sort by normalized 3-feature mean ascending, then product code ascending.
        usort($items, function (array $a, array $b): int {
            $scoreCompare = $a['mean_score'] <=> $b['mean_score'];

            if ($scoreCompare !== 0) {
                return $scoreCompare;
            }

            return strcmp($a['product_code'], $b['product_code']);
        });

        $initialCentroids = $this->selectInitialCentroids($items);
        $centroids = $initialCentroids;
        $assignments = [];
        $iterations = 0;

        for ($iteration = 1; $iteration <= self::MAX_ITERATIONS; $iteration++) {
            $newAssignments = [];
            $distances = [];

            foreach ($items as $index => $item) {
                $bestCluster = 0;
                $bestDistance = $this->euclideanDistance($item['normalized_values'], $centroids[0]);

                for ($cluster = 1; $cluster < self::K; $cluster++) {
                    $distance = $this->euclideanDistance($item['normalized_values'], $centroids[$cluster]);

                    // Strict '<' ensures equidistant ties always go to the lower centroid index.
                    if ($distance < $bestDistance) {
                        $bestDistance = $distance;
                        $bestCluster = $cluster;
                    }
                }

                $newAssignments[$index] = $bestCluster;
                $distances[$index] = $bestDistance;
            }

            $newAssignments = $this->resolveEmptyClusters($newAssignments, $distances);

            if ($newAssignments === $assignments) {
                break;
            }

            $assignments = $newAssignments;
            $iterations = $iteration;
            $centroids = $this->recomputeCentroids($items, $assignments);
        }

        $labeledCentroids = $this->labelCentroids($centroids);
        $labelByCluster = [];

        foreach ($labeledCentroids as $centroidInfo) {
            $labelByCluster[$centroidInfo['cluster']] = ClusterLabel::from($centroidInfo['label']);
        }

        $resultItems = [];

        foreach ($items as $index => $item) {
            $cluster = $assignments[$index];
            $resultItems[] = [
                'product_id' => $item['product_id'],
                'product_code' => $item['product_code'],
                'total_quantity' => $item['total_quantity'],
                'frequency' => $item['frequency'],
                'revenue' => $item['revenue'],
                'normalized_values' => array_map(
                    fn (float $value): float => round($value, 6),
                    $item['normalized_values'],
                ),
                'cluster' => $cluster,
                'label' => $labelByCluster[$cluster],
            ];
        }

        return [
            'iterations' => max(1, $iterations),
            'scaling_params' => $scalingParams,
            'initial_centroids' => $initialCentroids,
            'centroids' => $labeledCentroids,
            'items' => $resultItems,
        ];
    }

    /**
     * @return array<int, array{product_id: int, product_code: string, total_quantity: int, frequency: int, revenue: int}>
     */
    private function aggregateSales(string $startDate, string $endDate): array
    {
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereNull('sales.cancelled_at')
            ->where('sales.sale_date', '>=', $startDate)
            ->where('sales.sale_date', '<=', $endDate)
            ->groupBy('sale_items.product_id', 'products.code')
            ->havingRaw('SUM(sale_items.quantity) > 0')
            ->orderBy('products.code')
            ->selectRaw('sale_items.product_id as product_id')
            ->selectRaw('products.code as product_code')
            ->selectRaw('SUM(sale_items.quantity) as total_quantity')
            ->selectRaw('COUNT(DISTINCT sale_items.sale_id) as frequency')
            ->selectRaw('SUM(sale_items.subtotal) as revenue')
            ->get()
            ->map(fn (object $row): array => [
                'product_id' => (int) $row->product_id,
                'product_code' => (string) $row->product_code,
                'total_quantity' => (int) $row->total_quantity,
                'frequency' => (int) $row->frequency,
                'revenue' => (int) $row->revenue,
            ])
            ->all();
    }

    /**
     * @param  array<int, array{normalized_values: array<int, float>, point_key: string}>  $sortedItems
     * @return array<int, array<int, float>>
     */
    private function selectInitialCentroids(array $sortedItems): array
    {
        $count = count($sortedItems);
        $first = $sortedItems[0];

        $lastIndex = $count - 1;
        while ($lastIndex > 0 && $sortedItems[$lastIndex]['point_key'] === $first['point_key']) {
            $lastIndex--;
        }
        $last = $sortedItems[$lastIndex];

        $midBase = intdiv($count - 1, 2);
        $middle = null;

        for ($offset = 0; $offset < $count; $offset++) {
            $candidates = $offset === 0 ? [$midBase] : [$midBase - $offset, $midBase + $offset];

            foreach ($candidates as $candidateIndex) {
                if ($candidateIndex < 0 || $candidateIndex >= $count) {
                    continue;
                }

                $candidate = $sortedItems[$candidateIndex];
                if ($candidate['point_key'] !== $first['point_key'] && $candidate['point_key'] !== $last['point_key']) {
                    $middle = $candidate;

                    break 2;
                }
            }
        }

        return [
            $first['normalized_values'],
            $middle['normalized_values'],
            $last['normalized_values'],
        ];
    }

    /**
     * @param  array<int, int>  $assignments
     * @param  array<int, float>  $distances
     * @return array<int, int>
     */
    private function resolveEmptyClusters(array $assignments, array $distances): array
    {
        $counts = array_fill(0, self::K, 0);

        foreach ($assignments as $cluster) {
            $counts[$cluster]++;
        }

        for ($cluster = 0; $cluster < self::K; $cluster++) {
            if ($counts[$cluster] > 0) {
                continue;
            }

            $farthestIndex = null;
            $maxDistance = -1.0;

            foreach ($assignments as $itemIndex => $assignedCluster) {
                if ($counts[$assignedCluster] <= 1) {
                    continue;
                }

                if ($distances[$itemIndex] > $maxDistance) {
                    $maxDistance = $distances[$itemIndex];
                    $farthestIndex = $itemIndex;
                }
            }

            if ($farthestIndex !== null) {
                $previousCluster = $assignments[$farthestIndex];
                $counts[$previousCluster]--;
                $assignments[$farthestIndex] = $cluster;
                $counts[$cluster]++;
                $distances[$farthestIndex] = 0.0;
            }
        }

        return $assignments;
    }

    /**
     * @param  array<int, array{normalized_values: array<int, float>}>  $items
     * @param  array<int, int>  $assignments
     * @return array<int, array<int, float>>
     */
    private function recomputeCentroids(array $items, array $assignments): array
    {
        $sums = array_fill(0, self::K, [0.0, 0.0, 0.0]);
        $counts = array_fill(0, self::K, 0);

        foreach ($items as $index => $item) {
            $cluster = $assignments[$index];
            $counts[$cluster]++;
            $sums[$cluster][0] += $item['normalized_values'][0];
            $sums[$cluster][1] += $item['normalized_values'][1];
            $sums[$cluster][2] += $item['normalized_values'][2];
        }

        $centroids = [];

        for ($cluster = 0; $cluster < self::K; $cluster++) {
            $divisor = max(1, $counts[$cluster]);
            $centroids[$cluster] = [
                $sums[$cluster][0] / $divisor,
                $sums[$cluster][1] / $divisor,
                $sums[$cluster][2] / $divisor,
            ];
        }

        return $centroids;
    }

    /**
     * @param  array<int, array<int, float>>  $centroids
     * @return array<int, array{cluster: int, label: string, coordinates: array<int, float>, mean_score: float}>
     */
    private function labelCentroids(array $centroids): array
    {
        $ranked = [];

        foreach ($centroids as $cluster => $coordinates) {
            $ranked[] = [
                'cluster' => $cluster,
                'coordinates' => array_map(fn (float $v): float => round($v, 6), $coordinates),
                'mean_score' => round(($coordinates[0] + $coordinates[1] + $coordinates[2]) / 3.0, 6),
            ];
        }

        usort($ranked, function (array $a, array $b): int {
            $compare = $b['mean_score'] <=> $a['mean_score'];

            return $compare !== 0 ? $compare : ($a['cluster'] <=> $b['cluster']);
        });

        $labels = [ClusterLabel::Fast, ClusterLabel::Medium, ClusterLabel::Slow];

        foreach ($ranked as $rank => &$entry) {
            $entry['label'] = $labels[$rank]->value;
        }
        unset($entry);

        return $ranked;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    private function euclideanDistance(array $a, array $b): float
    {
        $d0 = $a[0] - $b[0];
        $d1 = $a[1] - $b[1];
        $d2 = $a[2] - $b[2];

        return sqrt(($d0 * $d0) + ($d1 * $d1) + ($d2 * $d2));
    }

    /**
     * @param  array<int, float>  $point
     */
    private function pointKey(array $point): string
    {
        return sprintf('%.12F|%.12F|%.12F', $point[0], $point[1], $point[2]);
    }
}
