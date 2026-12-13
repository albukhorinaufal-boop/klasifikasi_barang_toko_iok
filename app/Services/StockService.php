<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\StockOperationException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockEntry;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * @param  array{code: string, name: string, selling_price: int, initial_stock?: int, minimum_stock?: int}  $data
     */
    public function createProduct(array $data): Product
    {
        $initialStock = (int) ($data['initial_stock'] ?? 0);

        if ($initialStock < 0) {
            throw new StockOperationException('Stok awal tidak boleh kurang dari 0.');
        }

        return DB::transaction(function () use ($data, $initialStock): Product {
            $product = Product::query()->create([
                'code' => trim($data['code']),
                'name' => trim($data['name']),
                'selling_price' => (int) $data['selling_price'],
                'stock' => $initialStock,
                'minimum_stock' => (int) ($data['minimum_stock'] ?? 5),
                'is_active' => true,
            ]);

            if ($initialStock > 0) {
                StockMovement::query()->create([
                    'product_id' => $product->id,
                    'type' => StockMovementType::Initial,
                    'quantity' => $initialStock,
                    'balance' => $initialStock,
                    'reference' => 'INIT-'.$product->code,
                    'created_at' => now(),
                ]);
            }

            return $product;
        });
    }

    public function recordStockEntry(int $productId, string $entryDate, int $quantity, ?string $note = null): StockEntry
    {
        if ($quantity < 1) {
            throw new StockOperationException('Jumlah barang masuk harus minimal 1 pcs.');
        }

        return DB::transaction(function () use ($productId, $entryDate, $quantity, $note): StockEntry {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product) {
                throw new StockOperationException('Barang tidak ditemukan.');
            }

            if (! $product->is_active) {
                throw new StockOperationException("Barang {$product->name} berstatus nonaktif dan tidak dapat menerima stok masuk.");
            }

            $entry = StockEntry::query()->create([
                'product_id' => $product->id,
                'entry_date' => $entryDate,
                'quantity' => $quantity,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            $newBalance = $product->stock + $quantity;
            $product->update(['stock' => $newBalance]);

            StockMovement::query()->create([
                'product_id' => $product->id,
                'type' => StockMovementType::Entry,
                'quantity' => $quantity,
                'balance' => $newBalance,
                'reference' => 'ENT-'.str_pad((string) $entry->id, 5, '0', STR_PAD_LEFT),
                'created_at' => now(),
            ]);

            return $entry->setRelation('product', $product);
        });
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int, unit_price?: int|null}>  $items
     */
    public function recordSale(
        string $saleDate,
        array $items,
        ?string $transactionNumber = null,
        bool $affectStock = true,
    ): Sale {
        $mergedItems = $this->mergeDuplicateItems($items);

        if ($mergedItems === []) {
            throw new StockOperationException('Nota penjualan harus berisi minimal satu barang.');
        }

        return DB::transaction(function () use ($saleDate, $mergedItems, $transactionNumber, $affectStock): Sale {
            $productIds = array_keys($mergedItems);
            sort($productIds);

            // Lock products in ascending ID order to prevent deadlocks across concurrent sales.
            $products = Product::query()
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $linePayloads = [];
            $total = 0;

            foreach ($mergedItems as $productId => $item) {
                /** @var Product|null $product */
                $product = $products->get($productId);

                if (! $product) {
                    throw new StockOperationException('Salah satu barang tidak ditemukan.');
                }

                if ($affectStock && ! $product->is_active) {
                    throw new StockOperationException("Barang {$product->name} berstatus nonaktif dan tidak dapat dijual.");
                }

                $quantity = $item['quantity'];

                if ($quantity < 1) {
                    throw new StockOperationException("Jumlah jual untuk {$product->name} harus minimal 1 pcs.");
                }

                if ($affectStock && $product->stock < $quantity) {
                    throw new StockOperationException(
                        "Stok {$product->name} tidak mencukupi (tersedia {$product->stock} pcs, diminta {$quantity} pcs)."
                    );
                }

                $unitPrice = $item['unit_price'] ?? $product->selling_price;
                $subtotal = $quantity * $unitPrice;
                $total += $subtotal;

                $linePayloads[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $number = $transactionNumber !== null && trim($transactionNumber) !== ''
                ? trim($transactionNumber)
                : $this->generateTransactionNumber($saleDate);

            $sale = Sale::query()->create([
                'transaction_number' => $number,
                'sale_date' => $saleDate,
                'total' => $total,
            ]);

            foreach ($linePayloads as $payload) {
                /** @var Product $product */
                $product = $payload['product'];

                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'quantity' => $payload['quantity'],
                    'unit_price' => $payload['unit_price'],
                    'subtotal' => $payload['subtotal'],
                ]);

                if ($affectStock) {
                    $newBalance = $product->stock - $payload['quantity'];
                    $product->update(['stock' => $newBalance]);

                    StockMovement::query()->create([
                        'product_id' => $product->id,
                        'type' => StockMovementType::Sale,
                        'quantity' => -$payload['quantity'],
                        'balance' => $newBalance,
                        'reference' => $sale->transaction_number,
                        'created_at' => now(),
                    ]);
                }
            }

            return $sale;
        });
    }

    /**
     * @return array{sale: Sale, stock_restored: bool}
     */
    public function cancelSale(Sale $sale): array
    {
        return DB::transaction(function () use ($sale): array {
            $lockedSale = Sale::query()
                ->whereKey($sale->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSale->isCancelled()) {
                throw new StockOperationException("Nota {$lockedSale->transaction_number} sudah dibatalkan sebelumnya.");
            }

            // Only restore stock if this sale originally deducted stock (historical CSV imports do not).
            $hadStockDeduction = StockMovement::query()
                ->where('type', StockMovementType::Sale)
                ->where('reference', $lockedSale->transaction_number)
                ->exists();

            $lockedSale->update(['cancelled_at' => now()]);

            if ($hadStockDeduction) {
                $productIds = $lockedSale->items->pluck('product_id')->sort()->values()->all();

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($lockedSale->items as $item) {
                    /** @var Product $product */
                    $product = $products->get($item->product_id);
                    $newBalance = $product->stock + $item->quantity;

                    $product->update(['stock' => $newBalance]);

                    StockMovement::query()->create([
                        'product_id' => $product->id,
                        'type' => StockMovementType::Cancellation,
                        'quantity' => $item->quantity,
                        'balance' => $newBalance,
                        'reference' => $lockedSale->transaction_number,
                        'created_at' => now(),
                    ]);
                }
            }

            return [
                'sale' => $lockedSale,
                'stock_restored' => $hadStockDeduction,
            ];
        });
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int, unit_price?: int|null}>  $items
     * @return array<int, array{quantity: int, unit_price: int|null}>
     */
    private function mergeDuplicateItems(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];
            $unitPrice = isset($item['unit_price']) ? (int) $item['unit_price'] : null;

            if (! isset($merged[$productId])) {
                $merged[$productId] = [
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                ];

                continue;
            }

            if ($merged[$productId]['unit_price'] !== $unitPrice) {
                throw new StockOperationException('Barang yang sama dalam satu nota tidak boleh memiliki harga satuan berbeda.');
            }

            $merged[$productId]['quantity'] += $quantity;
        }

        return $merged;
    }

    private function generateTransactionNumber(string $saleDate): string
    {
        $prefix = 'TRX-'.Carbon::parse($saleDate)->format('Ymd').'-';

        $latestNumber = Sale::query()
            ->where('transaction_number', 'like', $prefix.'%')
            ->orderByDesc('transaction_number')
            ->lockForUpdate()
            ->value('transaction_number');

        $nextSequence = 1;

        if ($latestNumber !== null) {
            $suffix = substr($latestNumber, strlen($prefix));

            if (ctype_digit($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        return $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
