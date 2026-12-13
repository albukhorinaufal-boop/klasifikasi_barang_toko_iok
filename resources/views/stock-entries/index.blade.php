@extends('layouts.app')

@section('title', 'Barang Masuk')
@section('subtitle', 'Catat barang yang baru datang atau baru dibeli.')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <section aria-labelledby="stock-entry-form-heading" class="min-w-0 rounded-xl border border-line bg-surface p-5 shadow-card lg:col-span-4 lg:self-start">
            <h2 id="stock-entry-form-heading" class="text-base font-semibold text-ink">Catat Barang Masuk</h2>
            <p class="mt-1 text-sm text-ink-secondary">Stok barang bertambah otomatis dan tercatat di kartu stok.</p>

            @if ($activeProducts->isEmpty())
                <div class="mt-4">
                    <x-empty-state
                        icon="catalog"
                        title="Belum ada barang aktif"
                        description="Tambahkan barang terlebih dahulu sebelum mencatat barang masuk."
                    >
                        <a
                            href="{{ route('products.create') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                        >
                            Tambah Barang
                        </a>
                    </x-empty-state>
                </div>
            @else
                <form method="POST" action="{{ route('stock-entries.store') }}" data-prevent-double-submit class="mt-5 flex flex-col gap-4">
                    @csrf
                    <input type="hidden" name="submission_token" value="{{ \Illuminate\Support\Str::uuid()->toString() }}">

                    <div>
                        <label for="entry_date" class="block text-sm font-medium text-ink">Tanggal Masuk</label>
                        <div class="mt-1.5">
                            <x-date-input
                                id="entry_date"
                                name="entry_date"
                                :value="old('entry_date', now()->toDateString())"
                                :required="true"
                                :has-error="$errors->has('entry_date')"
                            />
                        </div>
                        @error('entry_date')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0">
                        <label for="product_id" class="block text-sm font-medium text-ink">Pilih Barang</label>
                        <select
                            id="product_id"
                            name="product_id"
                            required
                            class="mt-1.5 block min-h-11 w-full max-w-full rounded-lg border {{ $errors->has('product_id') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3 py-2 text-sm text-ink focus:border-brand-700"
                        >
                            <option value="">— Pilih barang aktif —</option>
                            @foreach ($activeProducts as $product)
                                <option
                                    value="{{ $product->id }}"
                                    @selected((int) old('product_id', $selectedProductId) === $product->id)
                                >
                                    {{ $product->code }} — {{ $product->name }} (Stok: {{ $product->stock }} pcs)
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="quantity" class="block text-sm font-medium text-ink">Jumlah Masuk (pcs)</label>
                        <input
                            id="quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            max="1000000"
                            step="1"
                            value="{{ old('quantity') }}"
                            required
                            placeholder="Contoh: 24"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('quantity') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-brand-700"
                        >
                        <p class="mt-1 text-xs text-ink-muted">Masukkan jumlah dalam satuan pcs.</p>
                        @error('quantity')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="note" class="block text-sm font-medium text-ink">Catatan (Opsional)</label>
                        <input
                            id="note"
                            name="note"
                            type="text"
                            maxlength="255"
                            value="{{ old('note') }}"
                            placeholder="Contoh: Belanja dari agen grosir"
                            class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('note') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700"
                        >
                        @error('note')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="mt-1 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
                    >
                        Simpan Barang Masuk
                    </button>
                </form>
            @endif
        </section>

        <section aria-labelledby="stock-entry-history-heading" class="min-w-0 rounded-xl border border-line bg-surface shadow-card lg:col-span-8">
            <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-end sm:justify-between">
                <h2 id="stock-entry-history-heading" class="text-base font-semibold text-ink">Riwayat Barang Masuk</h2>
                <form method="GET" action="{{ route('stock-entries.index') }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                    <div class="sm:w-38">
                        <x-date-input name="start_date" id="filter_start_date" :value="$startDate" :compact="true" aria-label="Dari tanggal" />
                    </div>
                    <span class="hidden text-xs text-ink-muted sm:inline">s/d</span>
                    <div class="sm:w-38">
                        <x-date-input name="end_date" id="filter_end_date" :value="$endDate" :compact="true" aria-label="Sampai tanggal" />
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-3.5 py-1.5 text-xs font-semibold text-ink hover:bg-canvas sm:flex-none"
                        >
                            Tampilkan
                        </button>
                        @if ($startDate !== '' || $endDate !== '')
                            <a
                                href="{{ route('stock-entries.index') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg px-2.5 py-1.5 text-xs font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            @if ($entries->isEmpty())
                <div class="p-6">
                    @if ($startDate !== '' || $endDate !== '')
                        <x-empty-state
                            icon="search"
                            title="Tidak ada barang masuk pada rentang tanggal ini"
                            description="Ubah rentang tanggal atau tampilkan seluruh riwayat."
                        >
                            <a
                                href="{{ route('stock-entries.index') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Tampilkan Semua
                            </a>
                        </x-empty-state>
                    @else
                        <x-empty-state
                            icon="inbox"
                            title="Belum ada riwayat barang masuk"
                            description="Isi formulir Catat Barang Masuk untuk mulai mencatat barang datang."
                        />
                    @endif
                </div>
            @else
                <div class="hidden overflow-x-auto sm:block">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Barang</th>
                                <th scope="col" class="px-4 py-3 text-right">Jumlah</th>
                                <th scope="col" class="px-4 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-surface">
                            @foreach ($entries as $entry)
                                <tr class="hover:bg-surface-subtle">
                                    <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-secondary">
                                        {{ $entry->entry_date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-ink">{{ $entry->product->name }}</p>
                                        <p class="font-mono text-xs text-ink-muted">{{ $entry->product->code }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-emerald-700">
                                        +{{ number_format($entry->quantity, 0, ',', '.') }} pcs
                                    </td>
                                    <td class="px-4 py-3 text-ink-secondary">
                                        {{ $entry->note ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-line sm:hidden">
                    @foreach ($entries as $entry)
                        <div class="flex flex-col gap-1.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $entry->product->name }}</p>
                                    <p class="font-mono text-xs text-ink-muted">{{ $entry->product->code }} · {{ $entry->entry_date->format('d/m/Y') }}</p>
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-emerald-700">
                                    +{{ number_format($entry->quantity, 0, ',', '.') }} pcs
                                </span>
                            </div>
                            @if ($entry->note)
                                <p class="text-xs text-ink-secondary">{{ $entry->note }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($entries->hasPages())
                    <div class="border-t border-line px-4 py-3">
                        {{ $entries->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
