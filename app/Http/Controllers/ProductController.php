<?php

namespace App\Http\Controllers;

use App\Exceptions\StockOperationException;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $status = $request->string('status', 'active')->toString();

        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'active';
        }

        $products = Product::query()
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($subQuery) use ($escapedSearch): void {
                    $subQuery->where('code', 'like', "%{$escapedSearch}%")
                        ->orWhere('name', 'like', "%{$escapedSearch}%");
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(StoreProductRequest $request, StockService $stockService): RedirectResponse
    {
        try {
            $product = $stockService->createProduct($request->validated());
        } catch (StockOperationException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('products.index')
            ->with('success', "Barang {$product->name} ({$product->code}) berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        $product->update([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'selling_price' => (int) $validated['selling_price'],
            'minimum_stock' => (int) $validated['minimum_stock'],
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', "Data barang {$product->name} berhasil diperbarui.");
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        $message = $product->is_active
            ? "Barang {$product->name} diaktifkan kembali."
            : "Barang {$product->name} dinonaktifkan.";

        return back()->with('success', $message);
    }
}
