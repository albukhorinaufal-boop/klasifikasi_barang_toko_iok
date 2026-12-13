@extends('layouts.app')

@section('title', 'Ubah Barang')
@section('subtitle', 'Perbarui informasi barang. Perubahan harga tidak mengubah riwayat nota sebelumnya.')

@section('actions')
    <a
        href="{{ route('products.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
    >
        Kembali
    </a>
@endsection

@section('content')
    <div class="max-w-2xl rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
        <form method="POST" action="{{ route('products.update', $product) }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="code" class="block text-sm font-medium text-ink">Kode Barang</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code', $product->code) }}"
                        required
                        maxlength="50"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('code') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm text-ink focus:border-brand-700"
                    >
                    @error('code')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="min-w-0">
                    <label for="selling_price" class="block text-sm font-medium text-ink">Harga Jual (Rp)</label>
                    <input
                        id="selling_price"
                        name="selling_price"
                        type="number"
                        min="1"
                        max="1000000000"
                        step="1"
                        value="{{ old('selling_price', $product->selling_price) }}"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('selling_price') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                    >
                    @error('selling_price')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-ink">Nama Barang</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $product->name) }}"
                    required
                    maxlength="150"
                    class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('name') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm text-ink focus:border-brand-700"
                >
                @error('name')
                    <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="current_stock" class="block text-sm font-medium text-ink">Stok Saat Ini (pcs)</label>
                    <input
                        id="current_stock"
                        type="text"
                        value="{{ number_format($product->stock, 0, ',', '.') }} pcs"
                        disabled
                        class="mt-1.5 block min-h-11 w-full cursor-not-allowed rounded-lg border border-line bg-surface-subtle px-3.5 py-2 text-sm tabular-nums text-ink-secondary"
                    >
                    <p class="mt-1 text-xs text-ink-muted">Stok hanya berubah lewat Barang Masuk, Penjualan, atau Pembatalan Nota.</p>
                </div>

                <div class="min-w-0">
                    <label for="minimum_stock" class="block text-sm font-medium text-ink">Stok Minimum (pcs)</label>
                    <input
                        id="minimum_stock"
                        name="minimum_stock"
                        type="number"
                        min="0"
                        max="1000000"
                        step="1"
                        value="{{ old('minimum_stock', $product->minimum_stock) }}"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('minimum_stock') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                    >
                    @error('minimum_stock')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
                <a
                    href="{{ route('products.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
