@extends('layouts.app')

@section('title', 'Pemantauan Stok')
@section('subtitle', 'Pantau sisa stok barang aktif, peringatan stok menipis (5 pcs atau kurang), dan kartu stok.')

@section('actions')
    <a
        href="{{ route('stock-entries.index') }}"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
    >
        <span>Catat Barang Masuk</span>
    </a>
@endsection

@section('content')
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('stocks.index', ['filter' => 'all', 'search' => $search !== '' ? $search : null]) }}"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $filter === 'all' ? 'border-emerald-200 bg-brand-50 text-brand-800' : 'border-line bg-surface text-ink-secondary hover:bg-canvas hover:text-ink' }}"
                >
                    <span>Semua Barang</span>
                    <span class="tabular-nums text-ink-muted">({{ number_format($totalActiveCount, 0, ',', '.') }})</span>
                </a>
                <a
                    href="{{ route('stocks.index', ['filter' => 'low', 'search' => $search !== '' ? $search : null]) }}"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $filter === 'low' ? 'border-rose-200 bg-rose-50 text-rose-900' : 'border-line bg-surface text-ink-secondary hover:bg-canvas hover:text-ink' }}"
                >
                    <span>Stok Menipis</span>
                    <span class="tabular-nums {{ $lowStockCount > 0 ? 'text-rose-700' : 'text-ink-muted' }}">({{ number_format($lowStockCount, 0, ',', '.') }})</span>
                </a>
            </div>

            <form method="GET" action="{{ route('stocks.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <label for="search" class="sr-only">Cari barang</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari kode atau nama..."
                    class="min-h-10 min-w-0 flex-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700 sm:w-64 sm:flex-none"
                >
                <button
                    type="submit"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-3.5 py-1.5 text-sm font-semibold text-ink hover:bg-canvas"
                >
                    Cari
                </button>
            </form>
        </div>

        @if ($products->isEmpty())
            <div class="p-6">
                @if ($totalActiveCount === 0)
                    <x-empty-state
                        icon="stock"
                        title="Belum ada barang untuk dipantau"
                        description="Tambahkan barang terlebih dahulu agar sisa stok dan peringatan stok menipis dapat dipantau."
                    >
                        <a
                            href="{{ route('products.create') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                        >
                            Tambah Barang
                        </a>
                        <a
                            href="{{ route('imports.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Impor CSV
                        </a>
                    </x-empty-state>
                @elseif ($search !== '')
                    <x-empty-state
                        icon="search"
                        title="Barang tidak ditemukan"
                        description="Tidak ada barang yang cocok dengan kata kunci pencarian Anda."
                    >
                        <a
                            href="{{ route('stocks.index', ['filter' => $filter]) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Reset Pencarian
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="check"
                        tone="positive"
                        title="Tidak ada barang dengan stok menipis"
                        description="Semua barang aktif saat ini memiliki stok di atas batas minimum."
                    >
                        <a
                            href="{{ route('stocks.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Lihat Semua Barang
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
                            <th scope="col" class="px-4 py-3 text-right">Sisa Stok</th>
                            <th scope="col" class="px-4 py-3 text-right">Stok Minimum</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($products as $product)
                            <tr class="hover:bg-surface-subtle">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-secondary">
                                    {{ $product->code }}
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">
                                    {{ $product->name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $product->isLowStock() ? 'text-rose-700' : 'text-ink' }}">
                                    {{ number_format($product->stock, 0, ',', '.') }} pcs
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-secondary">
                                    {{ number_format($product->minimum_stock, 0, ',', '.') }} pcs
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($product->isLowStock())
                                        <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                                            Stok Menipis
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Aman
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('stocks.card', $product) }}"
                                            class="rounded-md border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                                        >
                                            Kartu Stok
                                        </a>
                                        @if ($product->isLowStock())
                                            <a
                                                href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
                                                class="rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100"
                                            >
                                                Isi Stok
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line md:hidden">
                @foreach ($products as $product)
                    <div class="flex flex-col gap-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs text-ink-muted">{{ $product->code }}</p>
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                            </div>
                            @if ($product->isLowStock())
                                <span class="shrink-0 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800">Stok Menipis</span>
                            @else
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aman</span>
                            @endif
                        </div>
                        <p class="text-sm tabular-nums text-ink-secondary">
                            Sisa: <span class="font-bold {{ $product->isLowStock() ? 'text-rose-700' : 'text-ink' }}">{{ number_format($product->stock, 0, ',', '.') }} pcs</span>
                            <span class="text-xs text-ink-muted">(Min. {{ $product->minimum_stock }} pcs)</span>
                        </p>
                        <div class="flex items-center gap-2 pt-1">
                            <a
                                href="{{ route('stocks.card', $product) }}"
                                class="flex min-h-10 flex-1 items-center justify-center rounded-lg border border-line-strong bg-surface px-3 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Kartu Stok
                            </a>
                            @if ($product->isLowStock())
                                <a
                                    href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
                                    class="flex min-h-10 flex-1 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-900"
                                >
                                    Isi Stok
                                </a>
                            @endif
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
