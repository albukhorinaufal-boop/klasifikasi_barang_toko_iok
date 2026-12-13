@extends('layouts.app')

@section('title', 'Tambah Barang')
@section('subtitle', 'Daftarkan barang baru ke daftar barang Toko Kelontong IOK.')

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
        <form method="POST" action="{{ route('products.store') }}" class="flex flex-col gap-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="code" class="block text-sm font-medium text-ink">Kode Barang</label>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        value="{{ old('code') }}"
                        required
                        maxlength="50"
                        placeholder="Contoh: BRG-001"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('code') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700"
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
                        value="{{ old('selling_price') }}"
                        required
                        placeholder="Contoh: 5000"
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('selling_price') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-brand-700"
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
                    value="{{ old('name') }}"
                    required
                    maxlength="150"
                    placeholder="Contoh: Teh Bubuk Tong Tji"
                    class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('name') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700"
                >
                @error('name')
                    <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="min-w-0">
                    <label for="initial_stock" class="block text-sm font-medium text-ink">Stok Awal (pcs)</label>
                    <input
                        id="initial_stock"
                        name="initial_stock"
                        type="number"
                        min="0"
                        max="1000000"
                        step="1"
                        value="{{ old('initial_stock', 0) }}"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('initial_stock') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                    >
                    <p class="mt-1 text-xs text-ink-muted">Satuan dalam pcs. Jika lebih dari 0, otomatis tercatat di riwayat stok.</p>
                    @error('initial_stock')
                        <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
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
                        value="{{ old('minimum_stock', 5) }}"
                        required
                        class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('minimum_stock') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2 text-sm tabular-nums text-ink focus:border-brand-700"
                    >
                    <p class="mt-1 text-xs text-ink-muted">Bawaan toko adalah 5 pcs.</p>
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
                    Simpan Barang
                </button>
            </div>
        </form>
    </div>
@endsection
