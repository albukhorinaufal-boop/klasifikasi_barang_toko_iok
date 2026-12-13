<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\DateInput;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $filter = $request->string('filter', 'all')->toString();

        if (! in_array($filter, ['all', 'low'], true)) {
            $filter = 'all';
        }

        $totalActiveCount = Product::query()->active()->count();
        $lowStockCount = Product::query()->active()->lowStock()->count();

        $products = Product::query()
            ->active()
            ->when($filter === 'low', fn ($query) => $query->lowStock())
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
            ->paginate(20)
            ->withQueryString();

        return view('stocks.index', [
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'totalActiveCount' => $totalActiveCount,
            'lowStockCount' => $lowStockCount,
        ]);
    }

    public function card(Request $request, Product $product): View
    {
        $startDate = DateInput::toIso($request->string('start_date')->toString()) ?? '';
        $endDate = DateInput::toIso($request->string('end_date')->toString()) ?? '';

        $movements = StockMovement::query()
            ->whereBelongsTo($product)
            ->when($startDate !== '', fn ($query) => $query->where('created_at', '>=', "{$startDate} 00:00:00"))
            ->when($endDate !== '', fn ($query) => $query->where('created_at', '<=', "{$endDate} 23:59:59"))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('stocks.card', [
            'product' => $product,
            'movements' => $movements,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}
