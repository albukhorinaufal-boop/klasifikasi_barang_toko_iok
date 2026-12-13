<?php

namespace App\Http\Controllers;

use App\Enums\ClusterLabel;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use App\Models\Product;
use App\Models\Sale;
use App\Support\DateInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $this->resolveTab($request);
        $defaultStart = now()->startOfMonth()->toDateString();
        $defaultEnd = now()->toDateString();
        $hasCustomStart = $request->has('start_date');
        $hasCustomEnd = $request->has('end_date');
        $rawStart = $hasCustomStart ? $request->string('start_date')->toString() : $defaultStart;
        $rawEnd = $hasCustomEnd ? $request->string('end_date')->toString() : $defaultEnd;
        $dateError = null;

        $parsedStart = DateInput::toIso($rawStart);
        $parsedEnd = DateInput::toIso($rawEnd);
        $startDate = $parsedStart ?? $defaultStart;
        $endDate = $parsedEnd ?? $defaultEnd;

        if ($tab === 'sales') {
            if ($parsedStart === null || $parsedEnd === null) {
                $dateError = 'Format tanggal harus dd/mm/yyyy dan merupakan tanggal kalender yang valid.';
            } elseif ($startDate > $endDate) {
                $dateError = 'Tanggal awal tidak boleh melewati tanggal akhir.';
            }
        }

        $stockFilter = $request->string('stock_filter', 'all')->toString();
        if (! in_array($stockFilter, ['all', 'low'], true)) {
            $stockFilter = 'all';
        }
        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $labelFilter = $request->string('label', 'all')->toString();
        $validLabels = array_map(fn (ClusterLabel $case): string => $case->value, ClusterLabel::cases());
        if ($labelFilter !== 'all' && ! in_array($labelFilter, $validLabels, true)) {
            $labelFilter = 'all';
        }

        $sales = null;
        $salesSummary = ['count' => 0, 'quantity' => 0, 'revenue' => 0];
        $stocks = null;
        $stockSummary = ['active_count' => 0, 'low_count' => 0, 'total_units' => 0];
        $runs = collect();
        $selectedRun = null;
        $clusterResults = null;
        $clusterSummary = [
            'total' => 0,
            'fast' => 0,
            'medium' => 0,
            'slow' => 0,
            'validation_percentage' => null,
        ];

        if ($tab === 'sales' && $dateError === null) {
            $salesQuery = Sale::query()
                ->active()
                ->where('sale_date', '>=', $startDate)
                ->where('sale_date', '<=', $endDate);

            $salesSummary['count'] = (clone $salesQuery)->count();
            $salesSummary['revenue'] = (int) (clone $salesQuery)->sum('total');
            $salesSummary['quantity'] = (int) DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->whereNull('sales.cancelled_at')
                ->where('sales.sale_date', '>=', $startDate)
                ->where('sales.sale_date', '<=', $endDate)
                ->sum('sale_items.quantity');

            $sales = $salesQuery
                ->withCount('items')
                ->withSum('items', 'quantity')
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString();
        }

        if ($tab === 'stocks') {
            $stockSummary = [
                'active_count' => Product::query()->active()->count(),
                'low_count' => Product::query()->active()->lowStock()->count(),
                'total_units' => (int) Product::query()->active()->sum('stock'),
            ];

            $stocks = Product::query()
                ->active()
                ->when($stockFilter === 'low', fn ($query) => $query->lowStock())
                ->when($search !== '', function ($query) use ($escapedSearch): void {
                    $query->where(function ($subQuery) use ($escapedSearch): void {
                        $subQuery->where('code', 'like', "%{$escapedSearch}%")
                            ->orWhere('name', 'like', "%{$escapedSearch}%");
                    });
                })
                ->orderByRaw('CASE WHEN stock <= minimum_stock THEN 0 ELSE 1 END')
                ->orderBy('stock')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString();
        }

        if ($tab === 'clustering') {
            $runs = ClusteringRun::query()
                ->latest('created_at')
                ->latest('id')
                ->limit(30)
                ->get(['id', 'start_date', 'end_date', 'iterations', 'created_at']);

            $runId = $request->integer('run');
            $selectedRun = $runId > 0 ? ClusteringRun::query()->find($runId) : null;
            $selectedRun ??= ClusteringRun::query()->latest('created_at')->latest('id')->first();

            if ($selectedRun !== null) {
                $summaryRows = ClusteringResult::query()
                    ->where('clustering_run_id', $selectedRun->id)
                    ->select(['label', 'is_valid'])
                    ->get();

                $evaluated = $summaryRows->whereNotNull('is_valid');
                $validCount = $evaluated->where('is_valid', true)->count();

                $clusterSummary = [
                    'total' => $summaryRows->count(),
                    'fast' => $summaryRows->where('label', ClusterLabel::Fast)->count(),
                    'medium' => $summaryRows->where('label', ClusterLabel::Medium)->count(),
                    'slow' => $summaryRows->where('label', ClusterLabel::Slow)->count(),
                    'validation_percentage' => $evaluated->count() > 0
                        ? round(($validCount / $evaluated->count()) * 100, 1)
                        : null,
                ];

                $clusterResults = ClusteringResult::query()
                    ->where('clustering_run_id', $selectedRun->id)
                    ->with(['product:id,code,name'])
                    ->when($labelFilter !== 'all', fn ($query) => $query->where('label', $labelFilter))
                    ->orderByRaw(
                        'CASE label WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END',
                        [ClusterLabel::Fast->value, ClusterLabel::Medium->value],
                    )
                    ->orderByDesc('revenue')
                    ->orderBy('id')
                    ->paginate(25)
                    ->withQueryString();
            }
        }

        return view('reports.index', [
            'tab' => $tab,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateError' => $dateError,
            'stockFilter' => $stockFilter,
            'search' => $search,
            'labelFilter' => $labelFilter,
            'sales' => $sales,
            'salesSummary' => $salesSummary,
            'stocks' => $stocks,
            'stockSummary' => $stockSummary,
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'clusterResults' => $clusterResults,
            'clusterSummary' => $clusterSummary,
        ]);
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        $tab = $this->resolveTab($request);

        if ($tab === 'sales') {
            return $this->exportSales($request);
        }

        if ($tab === 'stocks') {
            return $this->exportStocks($request);
        }

        return $this->exportClustering($request);
    }

    private function exportSales(Request $request): StreamedResponse|RedirectResponse
    {
        $startDate = DateInput::toIso($request->string('start_date', now()->startOfMonth()->toDateString())->toString());
        $endDate = DateInput::toIso($request->string('end_date', now()->toDateString())->toString());

        if ($startDate === null || $endDate === null) {
            return redirect()
                ->route('reports.index', ['tab' => 'sales'])
                ->with('error', 'Format tanggal laporan harus dd/mm/yyyy.');
        }

        if ($startDate > $endDate) {
            return redirect()
                ->route('reports.index', ['tab' => 'sales', 'start_date' => DateInput::toDisplay($startDate), 'end_date' => DateInput::toDisplay($endDate)])
                ->with('error', 'Tanggal awal tidak boleh melewati tanggal akhir.');
        }

        $hasData = Sale::query()
            ->active()
            ->where('sale_date', '>=', $startDate)
            ->where('sale_date', '<=', $endDate)
            ->exists();

        if (! $hasData) {
            return redirect()
                ->route('reports.index', ['tab' => 'sales', 'start_date' => DateInput::toDisplay($startDate), 'end_date' => DateInput::toDisplay($endDate)])
                ->with('error', 'Tidak ada data penjualan pada periode ini untuk diunduh.');
        }

        $filename = "laporan_penjualan_{$startDate}_{$endDate}.csv";

        return response()->streamDownload(function () use ($startDate, $endDate): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['tanggal', 'nomor_nota', 'jumlah_jenis_barang', 'total_pcs', 'total_rupiah'], ',', '"', '');

            Sale::query()
                ->active()
                ->where('sale_date', '>=', $startDate)
                ->where('sale_date', '<=', $endDate)
                ->withCount('items')
                ->withSum('items', 'quantity')
                ->orderBy('sale_date')
                ->orderBy('id')
                ->chunk(200, function ($sales) use ($handle): void {
                    foreach ($sales as $sale) {
                        fputcsv($handle, [
                            $sale->sale_date->format('Y-m-d'),
                            $this->safeCsvCell($sale->transaction_number),
                            (int) $sale->items_count,
                            (int) ($sale->items_sum_quantity ?? 0),
                            (int) $sale->total,
                        ], ',', '"', '');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportStocks(Request $request): StreamedResponse|RedirectResponse
    {
        $stockFilter = $request->string('stock_filter', 'all')->toString();
        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $hasData = Product::query()
            ->active()
            ->when($stockFilter === 'low', fn ($query) => $query->lowStock())
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($subQuery) use ($escapedSearch): void {
                    $subQuery->where('code', 'like', "%{$escapedSearch}%")
                        ->orWhere('name', 'like', "%{$escapedSearch}%");
                });
            })
            ->exists();

        if (! $hasData) {
            return redirect()
                ->route('reports.index', ['tab' => 'stocks', 'stock_filter' => $stockFilter, 'search' => $search])
                ->with('error', 'Tidak ada data stok yang sesuai pilihan untuk diunduh.');
        }

        $filename = 'laporan_stok_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($stockFilter, $search, $escapedSearch): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['kode', 'nama_barang', 'harga_jual', 'sisa_stok', 'stok_minimum', 'status'], ',', '"', '');

            Product::query()
                ->active()
                ->when($stockFilter === 'low', fn ($query) => $query->lowStock())
                ->when($search !== '', function ($query) use ($escapedSearch): void {
                    $query->where(function ($subQuery) use ($escapedSearch): void {
                        $subQuery->where('code', 'like', "%{$escapedSearch}%")
                            ->orWhere('name', 'like', "%{$escapedSearch}%");
                    });
                })
                ->orderBy('code')
                ->chunk(200, function ($products) use ($handle): void {
                    foreach ($products as $product) {
                        fputcsv($handle, [
                            $this->safeCsvCell($product->code),
                            $this->safeCsvCell($product->name),
                            $product->selling_price,
                            $product->stock,
                            $product->minimum_stock,
                            $product->isLowStock() ? 'Stok Menipis' : 'Aman',
                        ], ',', '"', '');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function exportClustering(Request $request): StreamedResponse|RedirectResponse
    {
        $runId = $request->integer('run');
        $run = $runId > 0 ? ClusteringRun::query()->find($runId) : null;
        $run ??= ClusteringRun::query()->latest('created_at')->latest('id')->first();

        if (! $run) {
            return redirect()
                ->route('reports.index', ['tab' => 'clustering'])
                ->with('error', 'Belum ada hasil kelompok barang untuk diunduh.');
        }

        $labelFilter = $request->string('label', 'all')->toString();
        $validLabels = array_map(fn (ClusterLabel $case): string => $case->value, ClusterLabel::cases());
        if ($labelFilter !== 'all' && ! in_array($labelFilter, $validLabels, true)) {
            $labelFilter = 'all';
        }

        $hasData = ClusteringResult::query()
            ->where('clustering_run_id', $run->id)
            ->when($labelFilter !== 'all', fn ($query) => $query->where('label', $labelFilter))
            ->exists();

        if (! $hasData) {
            return redirect()
                ->route('reports.index', ['tab' => 'clustering', 'run' => $run->id, 'label' => $labelFilter])
                ->with('error', 'Tidak ada data kelompok barang untuk pilihan tersebut.');
        }

        $filename = 'laporan_kelompok_barang_'.$run->start_date->format('Y-m-d').'_'.$run->end_date->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($run, $labelFilter): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['kode', 'nama_barang', 'total_terjual', 'jumlah_nota', 'total_penjualan', 'kelompok', 'penilaian_pemilik'], ',', '"', '');

            ClusteringResult::query()
                ->where('clustering_run_id', $run->id)
                ->with(['product:id,code,name'])
                ->when($labelFilter !== 'all', fn ($query) => $query->where('label', $labelFilter))
                ->orderByRaw(
                    'CASE label WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END',
                    [ClusterLabel::Fast->value, ClusterLabel::Medium->value],
                )
                ->orderByDesc('revenue')
                ->orderBy('id')
                ->chunk(200, function ($results) use ($handle): void {
                    foreach ($results as $result) {
                        $validationText = match ($result->is_valid) {
                            true => 'Sesuai',
                            false => 'Tidak Sesuai',
                            default => 'Belum Dinilai',
                        };

                        fputcsv($handle, [
                            $this->safeCsvCell($result->product->code),
                            $this->safeCsvCell($result->product->name),
                            $result->total_quantity,
                            $result->frequency,
                            $result->revenue,
                            $result->label->displayName(),
                            $validationText,
                        ], ',', '"', '');
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveTab(Request $request): string
    {
        $tab = $request->string('tab', 'sales')->toString();

        return in_array($tab, ['sales', 'stocks', 'clustering'], true) ? $tab : 'sales';
    }

    private function safeCsvCell(string $value): string
    {
        $trimmed = ltrim($value, ' ');

        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
