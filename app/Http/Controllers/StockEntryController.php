<?php

namespace App\Http\Controllers;

use App\Exceptions\StockOperationException;
use App\Http\Requests\StoreStockEntryRequest;
use App\Models\Product;
use App\Models\StockEntry;
use App\Services\StockService;
use App\Support\DateInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StockEntryController extends Controller
{
    public function index(Request $request): View
    {
        $startDate = DateInput::toIso($request->string('start_date')->toString()) ?? '';
        $endDate = DateInput::toIso($request->string('end_date')->toString()) ?? '';
        $selectedProductId = $request->integer('product_id');

        $activeProducts = Product::query()
            ->active()
            ->select(['id', 'code', 'name', 'stock'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $entries = StockEntry::query()
            ->with(['product:id,code,name'])
            ->when($startDate !== '', fn ($query) => $query->where('entry_date', '>=', $startDate))
            ->when($endDate !== '', fn ($query) => $query->where('entry_date', '<=', $endDate))
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('stock-entries.index', [
            'activeProducts' => $activeProducts,
            'entries' => $entries,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'selectedProductId' => $selectedProductId,
        ]);
    }

    public function store(StoreStockEntryRequest $request, StockService $stockService): RedirectResponse
    {
        $validated = $request->validated();
        $submissionKey = 'submission:stock-entry:'.$request->user()->id.':'.$validated['submission_token'];

        // Atomic cache add prevents duplicate stock entries from rapid double clicks or replay requests.
        if (! Cache::add($submissionKey, true, now()->addMinutes(10))) {
            return redirect()
                ->route('stock-entries.index')
                ->with('error', 'Pengiriman ulang ditolak karena data barang masuk ini sudah diproses. Periksa riwayat sebelum mengirim ulang.');
        }

        try {
            $entry = $stockService->recordStockEntry(
                productId: (int) $validated['product_id'],
                entryDate: $validated['entry_date'],
                quantity: (int) $validated['quantity'],
                note: $validated['note'] ?? null,
            );
        } catch (StockOperationException $exception) {
            Cache::forget($submissionKey);

            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('stock-entries.index')
            ->with('success', "Stok masuk {$entry->product->name} (+{$entry->quantity} pcs) berhasil dicatat.");
    }
}
