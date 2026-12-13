<?php

namespace App\Services;

use App\Exceptions\StockOperationException;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CsvImportService
{
    public const array PRODUCT_HEADERS = ['code', 'name', 'selling_price', 'initial_stock'];

    public const array TRANSACTION_HEADERS = ['date', 'transaction_number', 'product_code', 'quantity', 'unit_price'];

    private const int MAX_PRICE = 1_000_000_000;

    private const int MAX_QUANTITY = 1_000_000;

    public function __construct(private readonly StockService $stockService) {}

    /**
     * @return array{
     *     type: string,
     *     mode: string|null,
     *     filename: string,
     *     token: string|null,
     *     total_rows: int,
     *     valid_rows: int,
     *     summary_count: int,
     *     errors: array<int, string>,
     *     preview_rows: array<int, array<string, mixed>>
     * }
     */
    public function preview(UploadedFile $file, string $type, ?string $mode = null): array
    {
        $expectedHeaders = $type === 'products' ? self::PRODUCT_HEADERS : self::TRANSACTION_HEADERS;
        $parsed = $this->readCsvFile($file->getRealPath(), $expectedHeaders);

        if ($parsed['fatal_error'] !== null) {
            return [
                'type' => $type,
                'mode' => $type === 'transactions' ? ($mode ?? 'historical') : null,
                'filename' => $file->getClientOriginalName(),
                'token' => null,
                'total_rows' => 0,
                'valid_rows' => 0,
                'summary_count' => 0,
                'errors' => [$parsed['fatal_error']],
                'preview_rows' => [],
            ];
        }

        if ($type === 'products') {
            return $this->validateProducts($parsed['rows'], $file->getClientOriginalName());
        }

        return $this->validateTransactions(
            $parsed['rows'],
            $file->getClientOriginalName(),
            $mode === 'live' ? 'live' : 'historical',
        );
    }

    /**
     * @return array{type: string, mode: string|null, imported_count: int}
     */
    public function commit(string $token): array
    {
        if (! Str::isUuid($token)) {
            throw new StockOperationException('Sesi pratinjau impor tidak berlaku. Silakan unggah ulang berkas CSV.');
        }

        $path = $this->stagingPath($token);

        if (! Storage::disk('local')->exists($path)) {
            throw new StockOperationException('Data pratinjau impor tidak ditemukan atau sudah habis waktunya. Silakan unggah ulang berkas CSV.');
        }

        $payload = json_decode((string) Storage::disk('local')->get($path), true);

        if (! is_array($payload) || ! isset($payload['type'], $payload['records'])) {
            Storage::disk('local')->delete($path);

            throw new StockOperationException('Format pratinjau impor tidak valid. Silakan unggah ulang berkas CSV.');
        }

        $type = (string) $payload['type'];
        $mode = isset($payload['mode']) ? (string) $payload['mode'] : null;
        $records = $payload['records'];

        $importedCount = DB::transaction(function () use ($type, $mode, $records): int {
            if ($type === 'products') {
                return $this->commitProducts($records);
            }

            return $this->commitTransactions($records, $mode === 'live');
        });

        Storage::disk('local')->delete($path);

        return [
            'type' => $type,
            'mode' => $mode,
            'imported_count' => $importedCount,
        ];
    }

    public function discard(?string $token): void
    {
        if ($token === null || ! Str::isUuid($token)) {
            return;
        }

        $path = $this->stagingPath($token);

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public function sampleCsv(string $type): string
    {
        if ($type === 'products') {
            return implode("\n", [
                'code,name,selling_price,initial_stock',
                'BRG-001,Teh Bubuk Tong Tji,5000,20',
                'BRG-002,Kopi Kapal Api Mix,2000,35',
            ])."\n";
        }

        return implode("\n", [
            'date,transaction_number,product_code,quantity,unit_price',
            '2026-11-01,TRX-20261101-0001,BRG-001,2,5000',
            '2026-11-01,TRX-20261101-0001,BRG-002,5,2000',
        ])."\n";
    }

    /**
     * @param  array<int, string>  $expectedHeaders
     * @return array{fatal_error: string|null, rows: array<int, array{line: int, values: array<int, string>}>}
     */
    private function readCsvFile(string|false $realPath, array $expectedHeaders): array
    {
        if ($realPath === false || ! is_readable($realPath)) {
            return ['fatal_error' => 'Berkas CSV tidak dapat dibaca.', 'rows' => []];
        }

        $handle = fopen($realPath, 'rb');

        if ($handle === false) {
            return ['fatal_error' => 'Berkas CSV tidak dapat dibuka.', 'rows' => []];
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');

            if ($header === false || $header === [null]) {
                return ['fatal_error' => 'Berkas CSV kosong.', 'rows' => []];
            }

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? (string) $header[0];
            $normalizedHeader = array_map(
                fn (mixed $column): string => Str::lower(trim((string) $column)),
                $header,
            );

            if ($normalizedHeader !== $expectedHeaders) {
                $expectedText = implode(',', $expectedHeaders);

                return [
                    'fatal_error' => "Header kolom CSV tidak sesuai. Header yang benar adalah: {$expectedText}",
                    'rows' => [],
                ];
            }

            $rows = [];
            $lineNumber = 1;

            while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $lineNumber++;

                $isBlankLine = count(array_filter($values, fn (mixed $v): bool => trim((string) $v) !== '')) === 0;
                if ($isBlankLine) {
                    continue;
                }

                $rows[] = [
                    'line' => $lineNumber,
                    'values' => array_map(fn (mixed $v): string => trim((string) $v), $values),
                ];
            }

            if ($rows === []) {
                return ['fatal_error' => 'Berkas CSV tidak memiliki baris data.', 'rows' => []];
            }

            return ['fatal_error' => null, 'rows' => $rows];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  array<int, array{line: int, values: array<int, string>}>  $rows
     */
    private function validateProducts(array $rows, string $filename): array
    {
        $existingCodes = Product::query()
            ->pluck('code')
            ->map(fn (string $code): string => Str::lower($code))
            ->flip()
            ->all();

        $seenCodes = [];
        $errors = [];
        $validRows = [];
        $previewRows = [];

        foreach ($rows as $row) {
            $line = $row['line'];
            $values = $row['values'];

            if (count($values) !== count(self::PRODUCT_HEADERS)) {
                $errors[] = "Baris {$line}: Jumlah kolom tidak sesuai (ditemukan ".count($values).', seharusnya 4).';

                continue;
            }

            [$code, $name, $sellingPriceRaw, $initialStockRaw] = $values;
            $rowHasError = false;

            if ($code === '') {
                $errors[] = "Baris {$line}: Kode barang wajib diisi.";
                $rowHasError = true;
            } elseif (mb_strlen($code) > 50) {
                $errors[] = "Baris {$line}: Kode barang '{$code}' melebihi 50 karakter.";
                $rowHasError = true;
            } else {
                $codeKey = Str::lower($code);
                if (isset($existingCodes[$codeKey])) {
                    $errors[] = "Baris {$line}: Kode barang '{$code}' sudah ada di sistem.";
                    $rowHasError = true;
                } elseif (isset($seenCodes[$codeKey])) {
                    $errors[] = "Baris {$line}: Kode barang '{$code}' duplikat dengan baris {$seenCodes[$codeKey]}.";
                    $rowHasError = true;
                } else {
                    $seenCodes[$codeKey] = $line;
                }
            }

            if ($name === '') {
                $errors[] = "Baris {$line}: Nama barang wajib diisi.";
                $rowHasError = true;
            } elseif (mb_strlen($name) > 150) {
                $errors[] = "Baris {$line}: Nama barang melebihi 150 karakter.";
                $rowHasError = true;
            }

            if (! $this->isStrictNonNegativeInteger($sellingPriceRaw) || (int) $sellingPriceRaw < 1 || (int) $sellingPriceRaw > self::MAX_PRICE) {
                $errors[] = "Baris {$line}: Harga jual '{$sellingPriceRaw}' harus bilangan bulat antara 1 sampai ".number_format(self::MAX_PRICE, 0, ',', '.').' tanpa titik ribuan.';
                $rowHasError = true;
            }

            if (! $this->isStrictNonNegativeInteger($initialStockRaw) || (int) $initialStockRaw > self::MAX_QUANTITY) {
                $errors[] = "Baris {$line}: Stok awal '{$initialStockRaw}' harus bilangan bulat antara 0 sampai ".number_format(self::MAX_QUANTITY, 0, ',', '.').' tanpa titik ribuan.';
                $rowHasError = true;
            }

            $previewRows[] = [
                'line' => $line,
                'code' => $code,
                'name' => $name,
                'selling_price' => $sellingPriceRaw,
                'initial_stock' => $initialStockRaw,
                'valid' => ! $rowHasError,
            ];

            if (! $rowHasError) {
                $validRows[] = [
                    'code' => $code,
                    'name' => $name,
                    'selling_price' => (int) $sellingPriceRaw,
                    'initial_stock' => (int) $initialStockRaw,
                    'minimum_stock' => 5,
                ];
            }
        }

        $token = null;

        if ($errors === []) {
            $token = $this->stagePayload([
                'type' => 'products',
                'mode' => null,
                'records' => $validRows,
            ]);
        }

        return [
            'type' => 'products',
            'mode' => null,
            'filename' => $filename,
            'token' => $token,
            'total_rows' => count($rows),
            'valid_rows' => count($validRows),
            'summary_count' => count($validRows),
            'errors' => $errors,
            'preview_rows' => array_slice($previewRows, 0, 15),
        ];
    }

    /**
     * @param  array<int, array{line: int, values: array<int, string>}>  $rows
     */
    private function validateTransactions(array $rows, string $filename, string $mode): array
    {
        $existingNumbers = Sale::query()
            ->pluck('transaction_number')
            ->map(fn (string $number): string => Str::lower($number))
            ->flip()
            ->all();

        $productsByCode = Product::query()
            ->select(['id', 'code', 'name', 'stock', 'is_active'])
            ->get()
            ->keyBy(fn (Product $product): string => Str::lower($product->code));

        $errors = [];
        $previewRows = [];
        $validRowCount = 0;
        $groupedTransactions = [];
        $requiredStockByProductId = [];

        foreach ($rows as $row) {
            $line = $row['line'];
            $values = $row['values'];

            if (count($values) !== count(self::TRANSACTION_HEADERS)) {
                $errors[] = "Baris {$line}: Jumlah kolom tidak sesuai (ditemukan ".count($values).', seharusnya 5).';

                continue;
            }

            [$date, $transactionNumber, $productCode, $quantityRaw, $unitPriceRaw] = $values;
            $rowHasError = false;

            if (! $this->isStrictDate($date)) {
                $errors[] = "Baris {$line}: Tanggal '{$date}' tidak valid (gunakan format YYYY-MM-DD).";
                $rowHasError = true;
            }

            $txKey = Str::lower($transactionNumber);

            if ($transactionNumber === '') {
                $errors[] = "Baris {$line}: Nomor transaksi wajib diisi.";
                $rowHasError = true;
            } elseif (mb_strlen($transactionNumber) > 60) {
                $errors[] = "Baris {$line}: Nomor transaksi '{$transactionNumber}' melebihi 60 karakter.";
                $rowHasError = true;
            } elseif (isset($existingNumbers[$txKey])) {
                $errors[] = "Baris {$line}: Nomor transaksi '{$transactionNumber}' sudah ada di sistem.";
                $rowHasError = true;
            }

            /** @var Product|null $product */
            $product = $productCode !== '' ? $productsByCode->get(Str::lower($productCode)) : null;

            if ($productCode === '') {
                $errors[] = "Baris {$line}: Kode barang wajib diisi.";
                $rowHasError = true;
            } elseif (! $product) {
                $errors[] = "Baris {$line}: Kode barang '{$productCode}' belum terdaftar.";
                $rowHasError = true;
            } elseif ($mode === 'live' && ! $product->is_active) {
                $errors[] = "Baris {$line}: Barang '{$product->code}' berstatus nonaktif dan tidak dapat diimpor sebagai transaksi berjalan.";
                $rowHasError = true;
            }

            if (! $this->isStrictNonNegativeInteger($quantityRaw) || (int) $quantityRaw < 1 || (int) $quantityRaw > self::MAX_QUANTITY) {
                $errors[] = "Baris {$line}: Jumlah '{$quantityRaw}' harus bilangan bulat antara 1 sampai ".number_format(self::MAX_QUANTITY, 0, ',', '.').' tanpa titik ribuan.';
                $rowHasError = true;
            }

            if (! $this->isStrictNonNegativeInteger($unitPriceRaw) || (int) $unitPriceRaw < 1 || (int) $unitPriceRaw > self::MAX_PRICE) {
                $errors[] = "Baris {$line}: Harga satuan '{$unitPriceRaw}' harus bilangan bulat antara 1 sampai ".number_format(self::MAX_PRICE, 0, ',', '.').' tanpa titik ribuan.';
                $rowHasError = true;
            }

            if (! $rowHasError && $product !== null) {
                $quantity = (int) $quantityRaw;
                $unitPrice = (int) $unitPriceRaw;

                if (! isset($groupedTransactions[$txKey])) {
                    $groupedTransactions[$txKey] = [
                        'transaction_number' => $transactionNumber,
                        'date' => $date,
                        'items' => [],
                    ];
                } elseif ($groupedTransactions[$txKey]['date'] !== $date) {
                    $errors[] = "Baris {$line}: Nomor transaksi '{$transactionNumber}' memiliki tanggal yang berbeda dalam satu berkas.";
                    $rowHasError = true;
                }

                if (! $rowHasError) {
                    if (! isset($groupedTransactions[$txKey]['items'][$product->id])) {
                        $groupedTransactions[$txKey]['items'][$product->id] = [
                            'product_id' => $product->id,
                            'quantity' => $quantity,
                            'unit_price' => $unitPrice,
                        ];
                    } elseif ($groupedTransactions[$txKey]['items'][$product->id]['unit_price'] !== $unitPrice) {
                        $errors[] = "Baris {$line}: Barang '{$product->code}' pada nota '{$transactionNumber}' memiliki harga satuan berbeda.";
                        $rowHasError = true;
                    } else {
                        $groupedTransactions[$txKey]['items'][$product->id]['quantity'] += $quantity;
                    }
                }

                if (! $rowHasError) {
                    $validRowCount++;
                    $requiredStockByProductId[$product->id] = ($requiredStockByProductId[$product->id] ?? 0) + $quantity;
                }
            }

            $previewRows[] = [
                'line' => $line,
                'date' => $date,
                'transaction_number' => $transactionNumber,
                'product_code' => $productCode,
                'quantity' => $quantityRaw,
                'unit_price' => $unitPriceRaw,
                'valid' => ! $rowHasError,
            ];
        }

        if ($mode === 'live') {
            $productsById = $productsByCode->keyBy('id');

            foreach ($requiredStockByProductId as $productId => $totalNeeded) {
                /** @var Product|null $product */
                $product = $productsById->get($productId);

                if ($product && $product->stock < $totalNeeded) {
                    $errors[] = "Stok barang {$product->name} ({$product->code}) tidak mencukupi untuk impor transaksi berjalan (tersedia {$product->stock} pcs, dibutuhkan {$totalNeeded} pcs).";
                }
            }
        }

        $records = array_map(
            fn (array $tx): array => [
                'transaction_number' => $tx['transaction_number'],
                'date' => $tx['date'],
                'items' => array_values($tx['items']),
            ],
            array_values($groupedTransactions),
        );

        $token = null;

        if ($errors === []) {
            $token = $this->stagePayload([
                'type' => 'transactions',
                'mode' => $mode,
                'records' => $records,
            ]);
        }

        return [
            'type' => 'transactions',
            'mode' => $mode,
            'filename' => $filename,
            'token' => $token,
            'total_rows' => count($rows),
            'valid_rows' => $validRowCount,
            'summary_count' => count($records),
            'errors' => $errors,
            'preview_rows' => array_slice($previewRows, 0, 15),
        ];
    }

    /**
     * @param  array<int, array{code: string, name: string, selling_price: int, initial_stock: int, minimum_stock: int}>  $records
     */
    private function commitProducts(array $records): int
    {
        $codes = array_column($records, 'code');
        $existing = Product::query()->whereIn('code', $codes)->pluck('code')->all();

        if ($existing !== []) {
            throw new StockOperationException('Impor dibatalkan karena kode barang berikut sudah terdaftar: '.implode(', ', $existing));
        }

        foreach ($records as $record) {
            $this->stockService->createProduct($record);
        }

        return count($records);
    }

    /**
     * @param  array<int, array{transaction_number: string, date: string, items: array<int, array{product_id: int, quantity: int, unit_price: int}>}>  $records
     */
    private function commitTransactions(array $records, bool $affectStock): int
    {
        $numbers = array_column($records, 'transaction_number');
        $existing = Sale::query()->whereIn('transaction_number', $numbers)->pluck('transaction_number')->all();

        if ($existing !== []) {
            throw new StockOperationException('Impor dibatalkan karena nomor transaksi berikut sudah ada: '.implode(', ', $existing));
        }

        foreach ($records as $record) {
            $this->stockService->recordSale(
                saleDate: $record['date'],
                items: $record['items'],
                transactionNumber: $record['transaction_number'],
                affectStock: $affectStock,
            );
        }

        return count($records);
    }

    private function isStrictNonNegativeInteger(string $value): bool
    {
        return preg_match('/^\d+$/', $value) === 1;
    }

    private function isStrictDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function stagePayload(array $payload): string
    {
        $token = Str::uuid()->toString();
        Storage::disk('local')->put($this->stagingPath($token), json_encode($payload, JSON_THROW_ON_ERROR));

        return $token;
    }

    private function stagingPath(string $token): string
    {
        $safeToken = preg_replace('/[^a-zA-Z0-9\-]/', '', $token) ?? '';

        return "imports/{$safeToken}.json";
    }
}
