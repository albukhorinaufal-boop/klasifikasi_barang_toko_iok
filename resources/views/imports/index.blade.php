@php
    $selectedType = old('type', $preview['type'] ?? 'products');
    $selectedMode = old('mode', $preview['mode'] ?? 'historical');
@endphp

@extends('layouts.app')

@section('title', 'Impor CSV')
@section('subtitle', 'Unggah berkas CSV barang atau transaksi, periksa hasilnya, lalu simpan sekaligus.')

@section('content')
    <div class="flex flex-col gap-6">
        <section aria-labelledby="csv-upload-heading" class="rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="csv-upload-heading" class="text-base font-semibold text-ink">Unggah Berkas CSV</h2>
                    <p class="mt-0.5 text-sm text-ink-secondary">Impor Data Barang terlebih dahulu sebelum Data Transaksi agar seluruh kode barang sudah terdaftar.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('imports.template', 'products') }}"
                        class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink"
                    >
                        Template Barang (.csv)
                    </a>
                    <a
                        href="{{ route('imports.template', 'transactions') }}"
                        class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink"
                    >
                        Template Transaksi (.csv)
                    </a>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('imports.preview') }}"
                enctype="multipart/form-data"
                data-import-form
                class="mt-5 flex flex-col gap-5 border-t border-line pt-5"
            >
                @csrf

                <fieldset>
                    <legend class="text-sm font-medium text-ink">Jenis Data</legend>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line-strong bg-surface p-3.5 transition hover:border-brand-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70">
                            <input
                                type="radio"
                                name="type"
                                value="products"
                                data-import-type
                                @checked($selectedType === 'products')
                                class="mt-0.5 size-4 shrink-0 accent-brand-700"
                            >
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink">Data Barang</span>
                                <span class="mt-0.5 block break-all font-mono text-xs text-ink-muted">code,name,selling_price,initial_stock</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line-strong bg-surface p-3.5 transition hover:border-brand-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70">
                            <input
                                type="radio"
                                name="type"
                                value="transactions"
                                data-import-type
                                @checked($selectedType === 'transactions')
                                class="mt-0.5 size-4 shrink-0 accent-brand-700"
                            >
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold text-ink">Data Transaksi</span>
                                <span class="mt-0.5 block break-all font-mono text-xs text-ink-muted">date,transaction_number,product_code,quantity,unit_price</span>
                            </span>
                        </label>
                    </div>
                    @error('type')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset data-import-mode-group class="{{ $selectedType === 'transactions' ? '' : 'hidden' }}">
                    <legend class="text-sm font-medium text-ink">Pengaruh terhadap Stok Saat Ini</legend>
                    <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line-strong bg-surface p-3.5 transition hover:border-brand-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70">
                            <input
                                type="radio"
                                name="mode"
                                value="historical"
                                @checked($selectedMode === 'historical')
                                class="mt-0.5 size-4 shrink-0 accent-brand-700"
                            >
                            <span>
                                <span class="block text-sm font-semibold text-ink">Riwayat Lama</span>
                                <span class="mt-0.5 block text-xs text-ink-secondary">Tidak mengurangi stok sekarang (cocok untuk catatan penjualan lama / Kelompok Barang).</span>
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line-strong bg-surface p-3.5 transition hover:border-brand-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50/70">
                            <input
                                type="radio"
                                name="mode"
                                value="live"
                                @checked($selectedMode === 'live')
                                class="mt-0.5 size-4 shrink-0 accent-brand-700"
                            >
                            <span>
                                <span class="block text-sm font-semibold text-ink">Transaksi Berjalan</span>
                                <span class="mt-0.5 block text-xs text-ink-secondary">Mengurangi stok sekarang dan mencatat riwayat stok. Ditolak jika stok barang kurang.</span>
                            </span>
                        </label>
                    </div>
                    @error('mode')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="file" class="block text-sm font-medium text-ink">Berkas CSV</label>
                    <div class="mt-1.5 flex flex-col gap-3 sm:flex-row sm:items-stretch">
                        <label
                            for="file"
                            class="relative flex min-h-11 min-w-0 flex-1 cursor-pointer items-center gap-3 rounded-lg border {{ $errors->has('file') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-2 py-1.5 transition focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-brand-700 hover:border-brand-600"
                        >
                            <input
                                id="file"
                                name="file"
                                type="file"
                                accept=".csv,text/csv"
                                required
                                data-file-input
                                class="sr-only"
                            >
                            <span class="inline-flex min-h-8 shrink-0 items-center rounded-md border border-line-strong bg-surface-subtle px-3 py-1 text-xs font-semibold text-ink">
                                Pilih Berkas
                            </span>
                            <span data-file-name class="min-w-0 flex-1 truncate text-sm text-ink-muted">
                                Belum ada berkas dipilih
                            </span>
                        </label>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
                        >
                            Periksa &amp; Pratinjau
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs text-ink-muted">
                        Format isi berkas CSV: tanggal tahun-bulan-hari (misal 2026-11-01), angka tanpa titik ribuan, maksimal 5 MB.
                    </p>
                    @error('file')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            </form>
        </section>

        @if (! is_array($preview))
            <section class="rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
                <x-empty-state
                    icon="upload"
                    title="Belum ada berkas yang diperiksa"
                    description="Pilih jenis data dan berkas CSV di atas untuk memeriksa isinya sebelum data disimpan."
                >
                    <a
                        href="{{ route('imports.template', 'products') }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                    >
                        Unduh Template Barang
                    </a>
                </x-empty-state>
            </section>
        @else
            @php
                $errorCount = count($preview['errors']);
                $canCommit = $errorCount === 0 && ! empty($preview['token']);
            @endphp

            <section aria-labelledby="csv-preview-heading" class="rounded-xl border border-line bg-surface shadow-card">
                <div class="flex flex-col gap-3 border-b border-line p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 id="csv-preview-heading" class="truncate text-base font-semibold text-ink">
                            Hasil Pemeriksaan: {{ $preview['filename'] }}
                        </h2>
                        <p class="mt-0.5 text-sm text-ink-secondary">
                            @if ($preview['type'] === 'products')
                                Jenis: Data Barang · {{ number_format($preview['total_rows'], 0, ',', '.') }} baris data
                            @else
                                Jenis: Data Transaksi ({{ $preview['mode'] === 'live' ? 'Transaksi Berjalan' : 'Riwayat Lama' }}) · {{ number_format($preview['total_rows'], 0, ',', '.') }} baris · {{ number_format($preview['summary_count'], 0, ',', '.') }} nota
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold tabular-nums text-emerald-800">
                            {{ number_format($preview['valid_rows'], 0, ',', '.') }} baris siap disimpan
                        </span>
                        <span class="inline-flex rounded-full border {{ $errorCount > 0 ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-line bg-surface-subtle text-ink-secondary' }} px-3 py-1 text-xs font-semibold tabular-nums">
                            {{ number_format($errorCount, 0, ',', '.') }} kesalahan
                        </span>
                    </div>
                </div>

                @if ($errorCount > 0)
                    <div class="border-b border-line bg-rose-50/70 p-5">
                        <p class="text-sm font-semibold text-rose-900">
                            Impor ditahan karena ditemukan {{ number_format($errorCount, 0, ',', '.') }} kesalahan. Perbaiki berkas CSV lalu unggah ulang.
                        </p>
                        <ul class="mt-3 max-h-60 list-disc space-y-1 overflow-y-auto pl-5 text-xs text-rose-900">
                            @foreach ($preview['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($preview['preview_rows']))
                    <div class="p-5">
                        <p class="mb-3 text-xs font-medium text-ink-muted">
                            Menampilkan {{ count($preview['preview_rows']) }} baris pertama dari {{ number_format($preview['total_rows'], 0, ',', '.') }} baris data:
                        </p>
                        <div class="overflow-x-auto rounded-lg border border-line">
                            @if ($preview['type'] === 'products')
                                <table class="min-w-full divide-y divide-line text-xs sm:text-sm">
                                    <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                                        <tr>
                                            <th scope="col" class="px-3 py-2.5">Baris</th>
                                            <th scope="col" class="px-3 py-2.5">Kode</th>
                                            <th scope="col" class="px-3 py-2.5">Nama Barang</th>
                                            <th scope="col" class="px-3 py-2.5 text-right">Harga Jual</th>
                                            <th scope="col" class="px-3 py-2.5 text-right">Stok Awal</th>
                                            <th scope="col" class="px-3 py-2.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line bg-surface">
                                        @foreach ($preview['preview_rows'] as $row)
                                            <tr class="{{ $row['valid'] ? '' : 'bg-rose-50/40' }}">
                                                <td class="whitespace-nowrap px-3 py-2 tabular-nums text-ink-muted">{{ $row['line'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 font-mono text-ink">{{ $row['code'] }}</td>
                                                <td class="px-3 py-2 text-ink">{{ $row['name'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-ink">{{ $row['selling_price'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-ink">{{ $row['initial_stock'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2">
                                                    @if ($row['valid'])
                                                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Siap</span>
                                                    @else
                                                        <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-800">Bermasalah</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <table class="min-w-full divide-y divide-line text-xs sm:text-sm">
                                    <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                                        <tr>
                                            <th scope="col" class="px-3 py-2.5">Baris</th>
                                            <th scope="col" class="px-3 py-2.5">Tanggal</th>
                                            <th scope="col" class="px-3 py-2.5">No. Transaksi</th>
                                            <th scope="col" class="px-3 py-2.5">Kode Barang</th>
                                            <th scope="col" class="px-3 py-2.5 text-right">Jumlah</th>
                                            <th scope="col" class="px-3 py-2.5 text-right">Harga Satuan</th>
                                            <th scope="col" class="px-3 py-2.5">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line bg-surface">
                                        @foreach ($preview['preview_rows'] as $row)
                                            <tr class="{{ $row['valid'] ? '' : 'bg-rose-50/40' }}">
                                                <td class="whitespace-nowrap px-3 py-2 tabular-nums text-ink-muted">{{ $row['line'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 tabular-nums text-ink">{{ \App\Support\DateInput::toDisplay($row['date']) }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 font-mono text-ink">{{ $row['transaction_number'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 font-mono text-ink">{{ $row['product_code'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-ink">{{ $row['quantity'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-ink">{{ $row['unit_price'] }}</td>
                                                <td class="whitespace-nowrap px-3 py-2">
                                                    @if ($row['valid'])
                                                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Siap</span>
                                                    @else
                                                        <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-800">Bermasalah</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 border-t border-line bg-surface-subtle px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <form method="POST" action="{{ route('imports.cancel') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-10 w-full items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink sm:w-auto"
                        >
                            Bersihkan Pratinjau
                        </button>
                    </form>

                    @if ($canCommit)
                        <form method="POST" action="{{ route('imports.commit') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-700 px-6 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 sm:w-auto"
                            >
                                Simpan Semua Data ({{ number_format($preview['summary_count'], 0, ',', '.') }} {{ $preview['type'] === 'products' ? 'barang' : 'nota' }})
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="inline-flex min-h-11 w-full cursor-not-allowed items-center justify-center rounded-lg border border-line bg-canvas px-6 py-2 text-sm font-semibold text-ink-muted sm:w-auto"
                        >
                            Simpan Semua Data (Nonaktif)
                        </button>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection
