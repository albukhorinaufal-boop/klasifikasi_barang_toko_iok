<?php

namespace App\Http\Controllers;

use App\Exceptions\StockOperationException;
use App\Http\Requests\PreviewCsvImportRequest;
use App\Services\CsvImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CsvImportController extends Controller
{
    private const string SESSION_KEY = 'csv_import_preview';

    public function index(Request $request): View
    {
        return view('imports.index', [
            'preview' => $request->session()->get(self::SESSION_KEY),
        ]);
    }

    public function preview(PreviewCsvImportRequest $request, CsvImportService $importService): RedirectResponse
    {
        $previous = $request->session()->get(self::SESSION_KEY);
        if (is_array($previous) && isset($previous['token'])) {
            $importService->discard($previous['token']);
        }

        $validated = $request->validated();
        $result = $importService->preview(
            file: $request->file('file'),
            type: $validated['type'],
            mode: $validated['mode'] ?? null,
        );

        $request->session()->put(self::SESSION_KEY, $result);

        return redirect()->route('imports.index');
    }

    public function commit(Request $request, CsvImportService $importService): RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        if (! is_array($preview) || empty($preview['token'])) {
            return redirect()
                ->route('imports.index')
                ->with('error', 'Tidak ada data pratinjau valid yang siap disimpan.');
        }

        try {
            $result = $importService->commit((string) $preview['token']);
        } catch (StockOperationException $exception) {
            $importService->discard((string) $preview['token']);
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('imports.index')
                ->with('error', $exception->getMessage());
        }

        $request->session()->forget(self::SESSION_KEY);

        if ($result['type'] === 'products') {
            $message = "Berhasil mengimpor {$result['imported_count']} data barang baru.";
        } else {
            $modeLabel = $result['mode'] === 'live' ? 'Transaksi Berjalan (stok dikurangi)' : 'Riwayat Lama (stok tidak berubah)';
            $message = "Berhasil mengimpor {$result['imported_count']} nota penjualan dengan mode {$modeLabel}.";
        }

        return redirect()
            ->route('imports.index')
            ->with('success', $message);
    }

    public function cancel(Request $request, CsvImportService $importService): RedirectResponse
    {
        $preview = $request->session()->get(self::SESSION_KEY);

        if (is_array($preview) && isset($preview['token'])) {
            $importService->discard((string) $preview['token']);
        }

        $request->session()->forget(self::SESSION_KEY);

        return redirect()
            ->route('imports.index')
            ->with('success', 'Pratinjau impor telah dibersihkan.');
    }

    public function template(string $type, CsvImportService $importService): Response
    {
        abort_unless(in_array($type, ['products', 'transactions'], true), 404);

        $filename = $type === 'products' ? 'template_barang.csv' : 'template_transaksi.csv';

        return response($importService->sampleCsv($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
