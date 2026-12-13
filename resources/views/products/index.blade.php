@extends('layouts.app')

@section('title', 'Data Barang')
@section('subtitle', 'Kelola daftar barang, harga jual, dan status aktif Toko Kelontong IOK.')

@section('actions')
    <a
        href="{{ route('products.create') }}"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
    >
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
        </svg>
        <span>Tambah Barang</span>
    </a>
@endsection

@section('content')
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <form method="GET" action="{{ route('products.index') }}" class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
                <label for="search" class="sr-only">Cari kode atau nama barang</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari kode atau nama barang..."
                    class="block min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700"
                >
            </div>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <label for="status" class="sr-only">Filter status</label>
                <select
                    id="status"
                    name="status"
                    class="min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700 sm:w-auto"
                >
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
                    <option value="all" @selected($status === 'all')>Semua Status</option>
                </select>
                <button
                    type="submit"
                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-2 text-sm font-semibold text-ink transition hover:bg-canvas"
                >
                    Cari
                </button>
                @if ($search !== '' || $status !== 'active')
                    <a
                        href="{{ route('products.index') }}"
                        class="col-span-2 inline-flex min-h-10 items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink sm:col-span-1"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        @if ($products->isEmpty())
            <div class="p-6">
                @if ($search !== '' || $status !== 'active')
                    <x-empty-state
                        icon="search"
                        title="Barang tidak ditemukan"
                        description="Coba kata kunci lain atau tampilkan kembali barang aktif."
                    >
                        <a
                            href="{{ route('products.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Tampilkan Barang Aktif
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="catalog"
                        title="Belum ada data barang"
                        description="Tambahkan barang satu per satu atau impor sekaligus lewat berkas CSV."
                    >
                        <a
                            href="{{ route('products.create') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                        >
                            Tambah Barang Pertama
                        </a>
                        <a
                            href="{{ route('imports.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Impor CSV
                        </a>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                        <tr>
                            <th scope="col" class="px-4 py-3">Kode</th>
                            <th scope="col" class="px-4 py-3">Nama Barang</th>
                            <th scope="col" class="px-4 py-3 text-right">Harga Jual</th>
                            <th scope="col" class="px-4 py-3 text-right">Stok</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            <tr class="hover:bg-surface-subtle">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-medium text-ink-secondary">
                                    {{ $product->code }}
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $product->name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">
                                    Rp {{ number_format($product->selling_price, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                    <span class="font-semibold {{ $product->isLowStock() && $product->is_active ? 'text-rose-700' : 'text-ink' }}">
                                        {{ number_format($product->stock, 0, ',', '.') }} pcs
                                    </span>
                                    @if ($product->isLowStock() && $product->is_active)
                                        <span class="ml-1.5 inline-flex rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-800">
                                            Stok Menipis
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($product->is_active)
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-line-strong bg-surface-subtle px-2.5 py-0.5 text-xs font-medium text-ink-secondary">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('products.edit', $product) }}"
                                            class="rounded-md border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink"
                                        >
                                            Ubah
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('products.toggle-active', $product) }}"
                                            data-confirm="{{ $product->is_active ? 'Nonaktifkan barang '.$product->name.'? Riwayat transaksi tetap tersimpan.' : 'Aktifkan kembali barang '.$product->name.'?' }}"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="rounded-md border px-2.5 py-1.5 text-xs font-semibold transition {{ $product->is_active ? 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}"
                                            >
                                                {{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line md:hidden">
                @foreach ($products as $product)
                    <div class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs text-ink-muted">{{ $product->code }}</p>
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                            </div>
                            @if ($product->is_active)
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                            @else
                                <span class="shrink-0 rounded-full border border-line-strong bg-surface-subtle px-2.5 py-0.5 text-xs font-medium text-ink-secondary">Nonaktif</span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="tabular-nums text-ink-secondary">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</span>
                            <div class="flex items-center gap-1.5 tabular-nums">
                                <span class="font-semibold {{ $product->isLowStock() && $product->is_active ? 'text-rose-700' : 'text-ink' }}">
                                    {{ number_format($product->stock, 0, ',', '.') }} pcs
                                </span>
                                @if ($product->isLowStock() && $product->is_active)
                                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-medium text-rose-800">Stok Menipis</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <a
                                href="{{ route('products.edit', $product) }}"
                                class="flex min-h-10 flex-1 items-center justify-center rounded-lg border border-line-strong bg-surface px-3 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Ubah
                            </a>
                            <form
                                method="POST"
                                action="{{ route('products.toggle-active', $product) }}"
                                class="flex-1"
                                data-confirm="{{ $product->is_active ? 'Nonaktifkan barang '.$product->name.'?' : 'Aktifkan kembali barang '.$product->name.'?' }}"
                            >
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="flex min-h-10 w-full items-center justify-center rounded-lg border px-3 text-xs font-semibold {{ $product->is_active ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}"
                                >
                                    {{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="border-t border-line px-4 py-3">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
