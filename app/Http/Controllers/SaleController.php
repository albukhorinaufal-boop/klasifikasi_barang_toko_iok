<?php

namespace App\Http\Controllers;

use App\Exceptions\StockOperationException;
use App\Http\Requests\StoreSaleRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Services\StockService;
use App\Support\DateInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $status = $request->string('status', 'all')->toString();
        $startDate = DateInput::toIso($request->string('start_date')->toString()) ?? '';
        $endDate = DateInput::toIso($request->string('end_date')->toString()) ?? '';

        if (! in_array($status, ['all', 'active', 'cancelled'], true)) {
            $status = 'all';
        }

        $sales = Sale::query()
            ->withCount('items')
            ->when($status === 'active', fn ($query) => $query->active())
            ->when($status === 'cancelled', fn ($query) => $query->cancelled())
            ->when($search !== '', fn ($query) => $query->where('transaction_number', 'like', "%{$escapedSearch}%"))
            ->when($startDate !== '', fn ($query) => $query->where('sale_date', '>=', $startDate))
            ->when($endDate !== '', fn ($query) => $query->where('sale_date', '<=', $endDate))
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', [
            'sales' => $sales,
            'search' => $search,
            'status' => $status,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function create(): View
    {
        $products = Product::query()
            ->active()
            ->select(['id', 'code', 'name', 'selling_price', 'stock'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('sales.create', [
            'products' => $products,
        ]);
    }

    public function store(StoreSaleRequest $request, StockService $stockService): RedirectResponse
    {
        $validated = $request->validated();
        $submissionKey = 'submission:sale:'.$request->user()->id.':'.$validated['submission_token'];

        // Atomic cache add prevents duplicate sales from rapid double clicks or replay requests.
        if (! Cache::add($submissionKey, true, now()->addMinutes(10))) {
            return redirect()
                ->route('sales.index')
                ->with('error', 'Pengiriman ulang ditolak karena nota penjualan ini sudah diproses. Periksa riwayat penjualan sebelum mengirim ulang.');
        }

        try {
            $sale = $stockService->recordSale(
                saleDate: $validated['sale_date'],
                items: $validated['items'],
            );
        } catch (StockOperationException $exception) {
            Cache::forget($submissionKey);

            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Nota {$sale->transaction_number} berhasil disimpan dan stok telah diperbarui.");
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items.product:id,code,name']);

        return view('sales.show', [
            'sale' => $sale,
        ]);
    }

    public function cancel(Sale $sale, StockService $stockService): RedirectResponse
    {
        try {
            $result = $stockService->cancelSale($sale);
        } catch (StockOperationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $cancelledSale = $result['sale'];
        $message = $result['stock_restored']
            ? "Nota {$cancelledSale->transaction_number} dibatalkan dan stok barang telah dikembalikan."
            : "Nota riwayat {$cancelledSale->transaction_number} dibatalkan (stok tidak diubah karena nota impor riwayat tidak memotong stok).";

        return redirect()
            ->route('sales.show', $cancelledSale)
            ->with('success', $message);
    }
}
