@php
    $oldItems = old('items', [['product_id' => '', 'quantity' => 1]]);
    if (! is_array($oldItems) || count($oldItems) === 0) {
        $oldItems = [['product_id' => '', 'quantity' => 1]];
    }
@endphp

@extends('layouts.app')

@section('title', 'Catat Penjualan')
@section('subtitle', 'Satu pembelian dicatat sebagai satu nota. Barang yang sama dalam satu nota otomatis digabung.')

@section('actions')
    <a
        href="{{ route('sales.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
    >
        Kembali
    </a>
@endsection

@section('content')
    @if ($products->isEmpty())
        <div class="rounded-xl border border-line bg-surface p-6 shadow-card">
            <x-empty-state
                icon="catalog"
                title="Belum ada barang aktif"
                description="Tambahkan barang terlebih dahulu sebelum mencatat penjualan."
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
        <form method="POST" action="{{ route('sales.store') }}" data-sale-form data-prevent-double-submit class="rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
            @csrf
            <input type="hidden" name="submission_token" value="{{ \Illuminate\Support\Str::uuid()->toString() }}">

            <div class="grid grid-cols-1 gap-4 border-b border-line pb-5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="sale_date" class="block text-sm font-medium text-ink">Tanggal Penjualan</label>
                    <div class="mt-1.5">
                        <x-date-input
                            id="sale_date"
                            name="sale_date"
                            :value="old('sale_date', now()->toDateString())"
                            :required="true"
                            :has-error="$errors->has('sale_date')"
                        />
                    </div>
                    @error('sale_date')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-0">
                    <p class="text-sm font-medium text-ink">Nomor Nota</p>
                    <p class="mt-1.5 flex min-h-11 items-center rounded-lg border border-line bg-surface-subtle px-3.5 text-sm text-ink-secondary">
                        Dibuat otomatis saat nota disimpan
                    </p>
                </div>
            </div>

            @if ($errors->has('items') || $errors->has('items.*'))
                <div role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                    Periksa kembali daftar barang dan jumlah pcs pada nota.
                </div>
            @endif

            <div class="mt-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-ink">Daftar Barang</h2>
                    <button
                        type="button"
                        data-add-sale-row
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-emerald-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-800 transition hover:bg-emerald-100"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
                        </svg>
                        <span>Tambah Baris Barang</span>
                    </button>
                </div>

                <div data-sale-rows class="flex flex-col gap-3">
                    @foreach ($oldItems as $index => $item)
                        <div data-sale-row class="grid grid-cols-1 gap-3 rounded-lg border border-line bg-surface-subtle p-3.5 md:grid-cols-12 md:items-end">
                            <div class="min-w-0 md:col-span-6">
                                <label class="block text-xs font-semibold text-ink-secondary">Barang</label>
                                <select
                                    name="items[{{ $index }}][product_id]"
                                    data-sale-product
                                    required
                                    class="mt-1 block min-h-11 w-full max-w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700"
                                >
                                    <option value="" data-price="0" data-stock="0">— Pilih barang —</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            data-price="{{ $product->selling_price }}"
                                            data-stock="{{ $product->stock }}"
                                            @selected((int) ($item['product_id'] ?? 0) === $product->id)
                                        >
                                            {{ $product->code }} — {{ $product->name }} (Stok: {{ $product->stock }} pcs · Rp {{ number_format($product->selling_price, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-3 md:col-span-5">
                                <div class="min-w-0">
                                    <label class="block text-xs font-semibold text-ink-secondary">Jumlah (pcs)</label>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        data-sale-quantity
                                        min="1"
                                        max="1000000"
                                        step="1"
                                        value="{{ $item['quantity'] ?? 1 }}"
                                        required
                                        class="mt-1 block min-h-11 w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                                    >
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-secondary">Subtotal</p>
                                    <p data-sale-subtotal class="mt-1 flex min-h-11 items-center justify-end rounded-lg border border-line bg-surface px-3 text-sm font-semibold tabular-nums text-ink">
                                        Rp 0
                                    </p>
                                </div>
                            </div>

                            <div class="flex justify-end md:col-span-1">
                                <button
                                    type="button"
                                    data-remove-sale-row
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-semibold text-ink-secondary transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-800 md:w-11"
                                    aria-label="Hapus baris barang"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-4 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-semibold text-ink-secondary">Total Nota</p>
                    <p data-sale-total class="text-2xl font-bold tracking-tight tabular-nums text-ink">Rp 0</p>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                    <a
                        href="{{ route('sales.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-6 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
                    >
                        Simpan Nota
                    </button>
                </div>
            </div>
        </form>

        <template data-sale-row-template>
            <div data-sale-row class="grid grid-cols-1 gap-3 rounded-lg border border-line bg-surface-subtle p-3.5 md:grid-cols-12 md:items-end">
                <div class="min-w-0 md:col-span-6">
                    <label class="block text-xs font-semibold text-ink-secondary">Barang</label>
                    <select
                        name="items[__INDEX__][product_id]"
                        data-sale-product
                        required
                        class="mt-1 block min-h-11 w-full max-w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700"
                    >
                        <option value="" data-price="0" data-stock="0">— Pilih barang —</option>
                        @foreach ($products as $product)
                            <option
                                value="{{ $product->id }}"
                                data-price="{{ $product->selling_price }}"
                                data-stock="{{ $product->stock }}"
                            >
                                {{ $product->code }} — {{ $product->name }} (Stok: {{ $product->stock }} pcs · Rp {{ number_format($product->selling_price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3 md:col-span-5">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-ink-secondary">Jumlah (pcs)</label>
                        <input
                            type="number"
                            name="items[__INDEX__][quantity]"
                            data-sale-quantity
                            min="1"
                            max="1000000"
                            step="1"
                            value="1"
                            required
                            class="mt-1 block min-h-11 w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                        >
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-ink-secondary">Subtotal</p>
                        <p data-sale-subtotal class="mt-1 flex min-h-11 items-center justify-end rounded-lg border border-line bg-surface px-3 text-sm font-semibold tabular-nums text-ink">
                            Rp 0
                        </p>
                    </div>
                </div>

                <div class="flex justify-end md:col-span-1">
                    <button
                        type="button"
                        data-remove-sale-row
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-semibold text-ink-secondary transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-800 md:w-11"
                        aria-label="Hapus baris barang"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    @endif
@endsection
