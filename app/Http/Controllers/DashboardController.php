<?php

namespace App\Http\Controllers;

use App\Enums\ClusterLabel;
use App\Models\ClusteringResult;
use App\Models\ClusteringRun;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $activeProductCount = Product::query()->active()->count();
        $lowStockCount = Product::query()->active()->lowStock()->count();

        $monthlySalesSummary = Sale::query()
            ->active()
            ->whereBetween('sale_date', [$monthStart, $monthEnd])
            ->selectRaw('COUNT(*) as sales_count, COALESCE(SUM(total), 0) as total_revenue')
            ->first();

        $monthlyQuantitySold = (int) DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereNull('sales.cancelled_at')
            ->whereBetween('sales.sale_date', [$monthStart, $monthEnd])
            ->sum('sale_items.quantity');

        $latestRun = ClusteringRun::query()->latest('created_at')->latest('id')->first();

        $clusterLabelsByProduct = collect();
        $clusterCounts = [
            ClusterLabel::Fast->value => 0,
            ClusterLabel::Medium->value => 0,
            ClusterLabel::Slow->value => 0,
        ];
        $unsoldCount = 0;
        $validationPercentage = null;
        $validationEvaluated = 0;

        if ($latestRun !== null) {
            $runResults = ClusteringResult::query()
                ->where('clustering_run_id', $latestRun->id)
                ->select(['product_id', 'label', 'is_valid'])
                ->get();

            $clusterLabelsByProduct = $runResults->pluck('label', 'product_id');

            foreach ($runResults as $row) {
                $labelKey = $row->label->value;
                if (isset($clusterCounts[$labelKey])) {
                    $clusterCounts[$labelKey]++;
                }
            }

            $evaluatedRows = $runResults->whereNotNull('is_valid');
            $validationEvaluated = $evaluatedRows->count();
            if ($validationEvaluated > 0) {
                $validRows = $evaluatedRows->where('is_valid', true)->count();
                $validationPercentage = round(($validRows / $validationEvaluated) * 100, 1);
            }

            $clusteredIds = $runResults->pluck('product_id');
            $unsoldCount = Product::query()
                ->active()
                ->when($clusteredIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $clusteredIds))
                ->count();
        }

        $lowStockProducts = Product::query()
            ->active()
            ->lowStock()
            ->select(['id', 'code', 'name', 'stock', 'minimum_stock'])
            ->get()
            ->sortBy(function (Product $product) use ($clusterLabelsByProduct): array {
                $label = $clusterLabelsByProduct->get($product->id);
                $priority = match ($label) {
                    ClusterLabel::Fast => 0,
                    ClusterLabel::Medium => 1,
                    ClusterLabel::Slow => 2,
                    default => 3,
                };

                return [$priority, $product->stock, $product->name];
            })
            ->take(10)
            ->values();

        return view('dashboard', [
            'activeProductCount' => $activeProductCount,
            'lowStockCount' => $lowStockCount,
            'monthlySalesCount' => (int) ($monthlySalesSummary->sales_count ?? 0),
            'monthlyQuantitySold' => $monthlyQuantitySold,
            'monthlyRevenue' => (int) ($monthlySalesSummary->total_revenue ?? 0),
            'latestRun' => $latestRun,
            'clusterCounts' => $clusterCounts,
            'unsoldCount' => $unsoldCount,
            'validationPercentage' => $validationPercentage,
            'validationEvaluated' => $validationEvaluated,
            'lowStockProducts' => $lowStockProducts,
            'clusterLabelsByProduct' => $clusterLabelsByProduct,
        ]);
    }
}
