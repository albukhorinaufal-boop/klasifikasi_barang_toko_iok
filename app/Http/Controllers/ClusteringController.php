<?php

namespace App\Http\Controllers;

use App\Enums\ClusterLabel;
use App\Exceptions\ClusteringException;
use App\Http\Requests\RunClusteringRequest;
use App\Http\Requests\ValidateClusteringResultRequest;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use App\Models\Product;
use App\Services\KMeansService;
use App\Support\DateInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClusteringController extends Controller
{
    public function index(Request $request, KMeansService $kmeansService): View
    {
        $runs = ClusteringRun::query()
            ->latest('created_at')
            ->latest('id')
            ->limit(30)
            ->get(['id', 'start_date', 'end_date', 'k', 'iterations', 'created_at']);

        $requestedRunId = $request->integer('run');
        $selectedRun = $requestedRunId > 0
            ? ClusteringRun::query()->find($requestedRunId)
            : null;
        $selectedRun ??= ClusteringRun::query()->latest('created_at')->latest('id')->first();

        $labelFilter = $request->string('label', 'all')->toString();
        $validLabels = array_map(fn (ClusterLabel $case): string => $case->value, ClusterLabel::cases());
        if ($labelFilter !== 'all' && ! in_array($labelFilter, $validLabels, true)) {
            $labelFilter = 'all';
        }

        $validationFilter = $request->string('validation', 'all')->toString();
        if (! in_array($validationFilter, ['all', 'pending', 'valid', 'invalid'], true)) {
            $validationFilter = 'all';
        }

        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $counts = [
            ClusterLabel::Fast->value => 0,
            ClusterLabel::Medium->value => 0,
            ClusterLabel::Slow->value => 0,
        ];
        $validationStats = [
            'total' => 0,
            'evaluated' => 0,
            'valid' => 0,
            'invalid' => 0,
            'percentage' => null,
        ];
        $results = null;
        $scatterPoints = collect();
        $unsoldProducts = collect();

        if ($selectedRun !== null) {
            $rawCounts = ClusteringResult::query()
                ->where('clustering_run_id', $selectedRun->id)
                ->selectRaw('label, COUNT(*) as total')
                ->groupBy('label')
                ->pluck('total', 'label');

            foreach ($counts as $labelName => $_) {
                $counts[$labelName] = (int) ($rawCounts->get($labelName) ?? 0);
            }

            $validationSummary = ClusteringResult::query()
                ->where('clustering_run_id', $selectedRun->id)
                ->selectRaw('COUNT(*) as total')
                ->selectRaw('SUM(CASE WHEN is_valid IS NOT NULL THEN 1 ELSE 0 END) as evaluated')
                ->selectRaw('SUM(CASE WHEN is_valid = 1 THEN 1 ELSE 0 END) as valid_count')
                ->selectRaw('SUM(CASE WHEN is_valid = 0 THEN 1 ELSE 0 END) as invalid_count')
                ->first();

            $evaluated = (int) ($validationSummary->evaluated ?? 0);
            $validCount = (int) ($validationSummary->valid_count ?? 0);

            $validationStats = [
                'total' => (int) ($validationSummary->total ?? 0),
                'evaluated' => $evaluated,
                'valid' => $validCount,
                'invalid' => (int) ($validationSummary->invalid_count ?? 0),
                'percentage' => $evaluated > 0 ? round(($validCount / $evaluated) * 100, 1) : null,
            ];

            $results = ClusteringResult::query()
                ->where('clustering_run_id', $selectedRun->id)
                ->with(['product:id,code,name,stock,minimum_stock,is_active'])
                ->when($labelFilter !== 'all', fn ($query) => $query->where('label', $labelFilter))
                ->when($validationFilter === 'pending', fn ($query) => $query->whereNull('is_valid'))
                ->when($validationFilter === 'valid', fn ($query) => $query->where('is_valid', true))
                ->when($validationFilter === 'invalid', fn ($query) => $query->where('is_valid', false))
                ->when($search !== '', function ($query) use ($escapedSearch): void {
                    $query->whereHas('product', function ($productQuery) use ($escapedSearch): void {
                        $productQuery->where('code', 'like', "%{$escapedSearch}%")
                            ->orWhere('name', 'like', "%{$escapedSearch}%");
                    });
                })
                ->orderByRaw(
                    'CASE label WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END',
                    [ClusterLabel::Fast->value, ClusterLabel::Medium->value],
                )
                ->orderByDesc('revenue')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString();

            $scatterPoints = ClusteringResult::query()
                ->where('clustering_run_id', $selectedRun->id)
                ->with(['product:id,code,name'])
                ->select(['id', 'clustering_run_id', 'product_id', 'normalized_values', 'label'])
                ->get();

            $clusteredProductIds = ClusteringResult::query()
                ->where('clustering_run_id', $selectedRun->id)
                ->pluck('product_id');

            $unsoldProducts = Product::query()
                ->active()
                ->when($clusteredProductIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $clusteredProductIds))
                ->select(['id', 'code', 'name', 'stock'])
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        }

        $defaultStartDate = now()->subMonths(3)->toDateString();
        $defaultEndDate = now()->toDateString();
        $activeStartIso = DateInput::toIso((string) old('start_date', $defaultStartDate)) ?? $defaultStartDate;
        $activeEndIso = DateInput::toIso((string) old('end_date', $defaultEndDate)) ?? $defaultEndDate;

        $periodStatus = $activeStartIso <= $activeEndIso
            ? $kmeansService->inspectPeriod($activeStartIso, $activeEndIso)
            : ['sold_products' => 0, 'distinct_points' => 0, 'can_run' => false];

        return view('clustering.index', [
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'counts' => $counts,
            'validationStats' => $validationStats,
            'results' => $results,
            'scatterPoints' => $scatterPoints,
            'unsoldProducts' => $unsoldProducts,
            'labelFilter' => $labelFilter,
            'validationFilter' => $validationFilter,
            'search' => $search,
            'defaultStartDate' => $defaultStartDate,
            'defaultEndDate' => $defaultEndDate,
            'periodStatus' => $periodStatus,
        ]);
    }

    public function checkPeriod(Request $request, KMeansService $kmeansService): JsonResponse
    {
        $startIso = DateInput::toIso($request->string('start_date')->toString());
        $endIso = DateInput::toIso($request->string('end_date')->toString());

        if ($startIso === null || $endIso === null) {
            return response()->json([
                'valid_range' => false,
                'sold_products' => 0,
                'distinct_points' => 0,
                'can_run' => false,
                'message' => 'Masukkan tanggal awal dan akhir dalam format dd/mm/yyyy.',
            ]);
        }

        if ($startIso > $endIso) {
            return response()->json([
                'valid_range' => false,
                'sold_products' => 0,
                'distinct_points' => 0,
                'can_run' => false,
                'message' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
            ]);
        }

        $status = $kmeansService->inspectPeriod($startIso, $endIso);

        return response()->json([
            'valid_range' => true,
            ...$status,
        ]);
    }

    public function store(RunClusteringRequest $request, KMeansService $kmeansService): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $run = $kmeansService->run(
                startDate: $validated['start_date'],
                endDate: $validated['end_date'],
            );
        } catch (ClusteringException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('clustering.index', ['run' => $run->id])
            ->with('success', 'Pengelompokan barang selesai disimpan.');
    }

    public function validateResult(
        ValidateClusteringResultRequest $request,
        ClusteringResult $clusteringResult,
    ): RedirectResponse {
        $isValid = $request->boolean('is_valid');

        $clusteringResult->update([
            'is_valid' => $isValid,
        ]);

        $clusteringResult->load('product:id,name');
        $statusText = $isValid ? 'Sesuai' : 'Tidak Sesuai';

        return back()->with('success', "Penilaian {$clusteringResult->product->name} ditandai {$statusText}.");
    }
}
