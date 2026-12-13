<?php

namespace Database\Seeders;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::query()->where('transaction_number', 'like', 'DEMO-TRX-%')->exists()) {
            $this->command?->warn('Data demo (DEMO-TRX-*) sudah ada di basis data. Seeder dilewati.');

            return;
        }

        $datasetPath = base_path('k-means/dataset/raw_data_toko_iok.csv');
        if (! is_readable($datasetPath)) {
            throw new RuntimeException('Berkas k-means/dataset/raw_data_toko_iok.csv tidak ditemukan.');
        }

        $datasetRows = $this->readDataset($datasetPath);
        $maxFrequency = max(array_column($datasetRows, 'frequency'));

        DB::transaction(function () use ($datasetRows, $maxFrequency): void {
            $now = now();
            $productsByCode = Product::query()->get()->keyBy('code');

            $stockEntriesPayload = [];
            $stockMovementsPayload = [];
            $lowStockCounters = ['high' => 0, 'medium' => 0, 'low' => 0];
            $mappedRows = [];

            foreach ($datasetRows as $index => $row) {
                $code = $row['code'];
                $unitPrice = intdiv($row['revenue'], $row['quantity']);

                $estimatedStock = $this->estimateShelfStock($row['quantity'], $index, $lowStockCounters);

                /** @var Product|null $product */
                $product = $productsByCode->get($code);

                if ($product === null) {
                    $product = Product::query()->create([
                        'code' => $code,
                        'name' => $row['name'],
                        'selling_price' => $unitPrice,
                        'stock' => $estimatedStock,
                        'minimum_stock' => 5,
                        'is_active' => true,
                    ]);
                    $productsByCode->put($code, $product);
                } else {
                    $product->update([
                        'selling_price' => $unitPrice,
                        'stock' => $estimatedStock,
                    ]);
                }

                $entryDate = Carbon::today()->subDays($index % 14);
                $stockEntriesPayload[] = [
                    'product_id' => $product->id,
                    'entry_date' => $entryDate->toDateString(),
                    'quantity' => $estimatedStock,
                    'note' => 'DEMO-Stok awal estimasi',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $stockMovementsPayload[] = [
                    'product_id' => $product->id,
                    'type' => StockMovementType::Entry->value,
                    'quantity' => $estimatedStock,
                    'balance' => $estimatedStock,
                    'reference' => 'DEMO-ENT-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'created_at' => $entryDate->copy()->setTime(8, 30),
                ];

                $mappedRows[] = [
                    'product_id' => $product->id,
                    'quantity' => $row['quantity'],
                    'frequency' => $row['frequency'],
                    'unit_price' => $unitPrice,
                ];
            }

            // Add 2 unsold demo products so the "Tidak Terjual" panel is populated during testing.
            $unsoldDemos = [
                ['code' => 'DEMO-901', 'name' => 'DEMO - Lampu Senter Cadangan', 'selling_price' => 25000, 'stock' => 10],
                ['code' => 'DEMO-902', 'name' => 'DEMO - Baterai Kotak 9V', 'selling_price' => 18000, 'stock' => 4],
            ];

            foreach ($unsoldDemos as $demo) {
                $unsoldProduct = Product::query()->firstOrCreate(
                    ['code' => $demo['code']],
                    [
                        'name' => $demo['name'],
                        'selling_price' => $demo['selling_price'],
                        'stock' => $demo['stock'],
                        'minimum_stock' => 5,
                        'is_active' => true,
                    ],
                );

                $stockMovementsPayload[] = [
                    'product_id' => $unsoldProduct->id,
                    'type' => StockMovementType::Initial->value,
                    'quantity' => $demo['stock'],
                    'balance' => $demo['stock'],
                    'reference' => 'INIT-'.$demo['code'],
                    'created_at' => Carbon::today()->subDays(10)->setTime(9, 0),
                ];
            }

            foreach (array_chunk($stockEntriesPayload, 200) as $chunk) {
                DB::table('stock_entries')->insert($chunk);
            }

            foreach (array_chunk($stockMovementsPayload, 200) as $chunk) {
                DB::table('stock_movements')->insert($chunk);
            }

            $receiptDates = [];
            $receiptTotals = array_fill(0, $maxFrequency, 0);
            $receiptItemsByIndex = array_fill(0, $maxFrequency, []);

            // Spread receipts evenly across the last 89 days (inside default 3-month K-Means period).
            for ($r = 0; $r < $maxFrequency; $r++) {
                $daysAgo = (int) floor(($maxFrequency - 1 - $r) * 89 / max(1, $maxFrequency - 1));
                $receiptDates[$r] = Carbon::today()->subDays($daysAgo)->toDateString();
            }

            foreach ($mappedRows as $item) {
                $freq = $item['frequency'];
                $baseQty = intdiv($item['quantity'], $freq);
                $remainder = $item['quantity'] % $freq;

                for ($j = 0; $j < $freq; $j++) {
                    $receiptIndex = (int) floor($j * $maxFrequency / $freq);
                    $qty = $baseQty + ($j < $remainder ? 1 : 0);
                    $subtotal = $qty * $item['unit_price'];

                    $receiptItemsByIndex[$receiptIndex][] = [
                        'product_id' => $item['product_id'],
                        'quantity' => $qty,
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $subtotal,
                    ];
                    $receiptTotals[$receiptIndex] += $subtotal;
                }
            }

            $salesPayload = [];
            for ($r = 0; $r < $maxFrequency; $r++) {
                $salesPayload[] = [
                    'transaction_number' => 'DEMO-TRX-'.str_pad((string) ($r + 1), 4, '0', STR_PAD_LEFT),
                    'sale_date' => $receiptDates[$r],
                    'total' => $receiptTotals[$r],
                    'cancelled_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($salesPayload, 300) as $chunk) {
                DB::table('sales')->insert($chunk);
            }

            $saleIdsByNumber = DB::table('sales')
                ->where('transaction_number', 'like', 'DEMO-TRX-%')
                ->pluck('id', 'transaction_number');

            $saleItemsPayload = [];
            for ($r = 0; $r < $maxFrequency; $r++) {
                $number = 'DEMO-TRX-'.str_pad((string) ($r + 1), 4, '0', STR_PAD_LEFT);
                $saleId = (int) $saleIdsByNumber[$number];

                foreach ($receiptItemsByIndex[$r] as $line) {
                    $saleItemsPayload[] = [
                        'sale_id' => $saleId,
                        'product_id' => $line['product_id'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'subtotal' => $line['subtotal'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($saleItemsPayload) >= 1000) {
                        DB::table('sale_items')->insert($saleItemsPayload);
                        $saleItemsPayload = [];
                    }
                }
            }

            if ($saleItemsPayload !== []) {
                DB::table('sale_items')->insert($saleItemsPayload);
            }

            // Add 2 cancelled demo receipts so cancelled state is visible and excluded from K-Means.
            $sampleItem = $mappedRows[0];
            $cancelledNumbers = ['DEMO-TRX-BATAL-01', 'DEMO-TRX-BATAL-02'];

            foreach ($cancelledNumbers as $idx => $number) {
                $saleId = DB::table('sales')->insertGetId([
                    'transaction_number' => $number,
                    'sale_date' => Carbon::today()->subDays($idx + 1)->toDateString(),
                    'total' => $sampleItem['unit_price'] * 5,
                    'cancelled_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('sale_items')->insert([
                    'sale_id' => $saleId,
                    'product_id' => $sampleItem['product_id'],
                    'quantity' => 5,
                    'unit_price' => $sampleItem['unit_price'],
                    'subtotal' => $sampleItem['unit_price'] * 5,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    /**
     * @return array<int, array{code: string, name: string, quantity: int, frequency: int, revenue: int}>
     */
    private function readDataset(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka berkas dataset.');
        }

        $rows = [];

        try {
            fgetcsv($handle, 0, ',', '"', '');

            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if (count($values) < 5) {
                    continue;
                }

                $rows[] = [
                    'code' => trim($values[0]),
                    'name' => trim($values[1]),
                    'quantity' => (int) $values[2],
                    'frequency' => (int) $values[3],
                    'revenue' => (int) $values[4],
                ];
            }
        } finally {
            fclose($handle);
        }

        usort($rows, fn (array $a, array $b): int => strcmp($a['code'], $b['code']));

        return $rows;
    }

    /**
     * @param  array{high: int, medium: int, low: int}  $lowStockCounters
     */
    private function estimateShelfStock(int $threeMonthQty, int $index, array &$lowStockCounters): int
    {
        if ($threeMonthQty >= 500) {
            if ($lowStockCounters['high'] < 5 && $index % 7 === 0) {
                $lowStockCounters['high']++;

                return 2 + ($lowStockCounters['high'] % 4);
            }

            return 24 + (($index * 7) % 37);
        }

        if ($threeMonthQty >= 100) {
            if ($lowStockCounters['medium'] < 4 && $index % 11 === 0) {
                $lowStockCounters['medium']++;

                return 2 + ($lowStockCounters['medium'] % 4);
            }

            return 12 + (($index * 5) % 19);
        }

        if ($lowStockCounters['low'] < 3 && $index % 13 === 0) {
            $lowStockCounters['low']++;

            return 1 + ($lowStockCounters['low'] % 5);
        }

        return 7 + (($index * 3) % 10);
    }
}
