@php
    use App\Enums\ClusterLabel;
    use App\Support\DateInput;
@endphp

@extends('layouts.app')

@section('title', 'Laporan')
@section('subtitle', 'Saring dan unduh laporan penjualan, stok, dan kelompok barang dalam format CSV.')

@section('content')
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-wrap gap-2 border-b border-line p-4">
            <a
                href="{{ route('reports.index', ['tab' => 'sales']) }}"
                class="inline-flex min-h-10 items-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition {{ $tab === 'sales' ? 'border-emerald-200 bg-brand-50 text-brand-800' : 'border-line bg-surface text-ink-secondary hover:bg-canvas hover:text-ink' }}"
            >
                Laporan Penjualan
            </a>
            <a
                href="{{ route('reports.index', ['tab' => 'stocks']) }}"
                class="inline-flex min-h-10 items-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition {{ $tab === 'stocks' ? 'border-emerald-200 bg-brand-50 text-brand-800' : 'border-line bg-surface text-ink-secondary hover:bg-canvas hover:text-ink' }}"
            >
                Laporan Stok
            </a>
            <a
                href="{{ route('reports.index', ['tab' => 'clustering']) }}"
                class="inline-flex min-h-10 items-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition {{ $tab === 'clustering' ? 'border-emerald-200 bg-brand-50 text-brand-800' : 'border-line bg-surface text-ink-secondary hover:bg-canvas hover:text-ink' }}"
            >
                Laporan Kelompok Barang
            </a>
        </div>

        @if ($tab === 'sales')
            @php
                $canExportSales = $dateError === null && $sales !== null && $sales->isNotEmpty();
            @endphp
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-end lg:justify-between">
                <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-end">
                    <input type="hidden" name="tab" value="sales">
                    <div class="sm:w-44">
                        <label for="start_date" class="block text-xs font-semibold text-ink-secondary">Dari Tanggal</label>
                        <div class="mt-1">
                            <x-date-input id="start_date" name="start_date" :value="$startDate" :required="true" :compact="true" />
                        </div>
                    </div>
                    <div class="sm:w-44">
                        <label for="end_date" class="block text-xs font-semibold text-ink-secondary">Sampai Tanggal</label>
                        <div class="mt-1">
                            <x-date-input id="end_date" name="end_date" :value="$endDate" :required="true" :compact="true" />
                        </div>
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-2 text-sm font-semibold text-ink hover:bg-canvas"
                    >
                        Terapkan
                    </button>
                </form>

                <div class="flex flex-col items-start gap-1 lg:items-end">
                    @if ($canExportSales)
                        <a
                            href="{{ route('reports.export', ['tab' => 'sales', 'start_date' => DateInput::toDisplay($startDate), 'end_date' => DateInput::toDisplay($endDate)]) }}"
                            class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="inline-flex min-h-10 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg border border-line bg-canvas px-4 py-2 text-sm font-semibold text-ink-muted sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </button>
                        <p class="text-xs text-ink-muted">Tidak ada data penjualan pada periode ini untuk diunduh.</p>
                    @endif
                </div>
            </div>

            @if ($dateError !== null)
                <div role="alert" class="m-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                    {{ $dateError }}
                </div>
            @else
                <dl class="grid grid-cols-1 divide-y divide-line border-b border-line bg-surface-subtle sm:grid-cols-3 sm:divide-y-0 sm:divide-x">
                    <div class="px-5 py-3.5">
                        <dt class="text-xs font-medium text-ink-secondary">Nota Aktif</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">{{ number_format($salesSummary['count'], 0, ',', '.') }} nota</dd>
                    </div>
                    <div class="px-5 py-3.5">
                        <dt class="text-xs font-medium text-ink-secondary">Total Terjual</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">{{ number_format($salesSummary['quantity'], 0, ',', '.') }} pcs</dd>
                    </div>
                    <div class="px-5 py-3.5">
                        <dt class="text-xs font-medium text-ink-secondary">Total Penjualan</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">Rp {{ number_format($salesSummary['revenue'], 0, ',', '.') }}</dd>
                    </div>
                </dl>

                @if ($sales->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            icon="receipt"
                            title="Tidak ada penjualan aktif pada periode ini"
                            description="Catat penjualan baru atau ubah rentang tanggal laporan."
                        >
                            <a
                                href="{{ route('sales.create') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                            >
                                Catat Penjualan
                            </a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Tanggal</th>
                                    <th scope="col" class="px-4 py-3">Nomor Nota</th>
                                    <th scope="col" class="px-4 py-3 text-right">Jenis Barang</th>
                                    <th scope="col" class="px-4 py-3 text-right">Total Pcs</th>
                                    <th scope="col" class="px-4 py-3 text-right">Total Nota</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($sales as $sale)
                                    <tr class="hover:bg-surface-subtle">
                                        <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-secondary">{{ $sale->sale_date->format('d/m/Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold">
                                            <a href="{{ route('sales.show', $sale) }}" class="text-brand-700 hover:underline">{{ $sale->transaction_number }}</a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-secondary">{{ $sale->items_count }} barang</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-secondary">{{ number_format((int) ($sale->items_sum_quantity ?? 0), 0, ',', '.') }} pcs</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">Rp {{ number_format($sale->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-line md:hidden">
                        @foreach ($sales as $sale)
                            <a href="{{ route('sales.show', $sale) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-surface-subtle">
                                <div class="min-w-0">
                                    <p class="truncate font-mono text-xs font-semibold text-brand-700">{{ $sale->transaction_number }}</p>
                                    <p class="mt-0.5 text-xs text-ink-muted">{{ $sale->sale_date->format('d/m/Y') }} · {{ $sale->items_count }} brg · {{ number_format((int) ($sale->items_sum_quantity ?? 0), 0, ',', '.') }} pcs</p>
                                </div>
                                <span class="shrink-0 text-sm font-bold tabular-nums text-ink">Rp {{ number_format($sale->total, 0, ',', '.') }}</span>
                            </a>
                        @endforeach
                    </div>

                    @if ($sales->hasPages())
                        <div class="border-t border-line px-4 py-3">{{ $sales->links() }}</div>
                    @endif
                @endif
            @endif
        @elseif ($tab === 'stocks')
            @php
                $canExportStocks = $stocks !== null && $stocks->isNotEmpty();
            @endphp
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-end lg:justify-between">
                <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-end">
                    <input type="hidden" name="tab" value="stocks">
                    <div>
                        <label for="stock_filter" class="block text-xs font-semibold text-ink-secondary">Status Stok</label>
                        <select
                            id="stock_filter"
                            name="stock_filter"
                            class="mt-1 min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                        >
                            <option value="all" @selected($stockFilter === 'all')>Semua Barang Aktif</option>
                            <option value="low" @selected($stockFilter === 'low')>Hanya Stok Menipis (&le; 5 pcs)</option>
                        </select>
                    </div>
                    <div>
                        <label for="search" class="block text-xs font-semibold text-ink-secondary">Cari Barang</label>
                        <input
                            id="search"
                            name="search"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Kode atau nama..."
                            class="mt-1 min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700 sm:w-52"
                        >
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-2 text-sm font-semibold text-ink hover:bg-canvas"
                    >
                        Terapkan
                    </button>
                </form>

                <div class="flex flex-col items-start gap-1 lg:items-end">
                    @if ($canExportStocks)
                        <a
                            href="{{ route('reports.export', ['tab' => 'stocks', 'stock_filter' => $stockFilter, 'search' => $search]) }}"
                            class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="inline-flex min-h-10 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg border border-line bg-canvas px-4 py-2 text-sm font-semibold text-ink-muted sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </button>
                        <p class="text-xs text-ink-muted">Tidak ada data stok yang sesuai pilihan untuk diunduh.</p>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-1 divide-y divide-line border-b border-line bg-surface-subtle sm:grid-cols-3 sm:divide-y-0 sm:divide-x">
                <div class="px-5 py-3.5">
                    <dt class="text-xs font-medium text-ink-secondary">Barang Aktif</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">{{ number_format($stockSummary['active_count'], 0, ',', '.') }} item</dd>
                </div>
                <div class="px-5 py-3.5">
                    <dt class="text-xs font-medium text-ink-secondary">Stok Menipis</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums {{ $stockSummary['low_count'] > 0 ? 'text-rose-700' : 'text-ink' }}">{{ number_format($stockSummary['low_count'], 0, ',', '.') }} item</dd>
                </div>
                <div class="px-5 py-3.5">
                    <dt class="text-xs font-medium text-ink-secondary">Total Stok</dt>
                    <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">{{ number_format($stockSummary['total_units'], 0, ',', '.') }} pcs</dd>
                </div>
            </dl>

            @if ($stocks->isEmpty())
                <div class="p-6">
                    <x-empty-state
                        icon="{{ $stockSummary['active_count'] === 0 ? 'stock' : 'search' }}"
                        title="{{ $stockSummary['active_count'] === 0 ? 'Belum ada barang untuk dilaporkan' : 'Tidak ada data stok yang sesuai' }}"
                        description="{{ $stockSummary['active_count'] === 0 ? 'Tambahkan barang terlebih dahulu agar laporan stok tersedia.' : 'Ubah pilihan status stok atau kata kunci pencarian.' }}"
                    >
                        @if ($stockSummary['active_count'] === 0)
                            <a
                                href="{{ route('products.create') }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                            >
                                Tambah Barang
                            </a>
                        @else
                            <a
                                href="{{ route('reports.index', ['tab' => 'stocks']) }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Tampilkan Semua
                            </a>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                            <tr>
                                <th scope="col" class="px-4 py-3">Kode</th>
                                <th scope="col" class="px-4 py-3">Nama Barang</th>
                                <th scope="col" class="px-4 py-3 text-right">Harga Jual</th>
                                <th scope="col" class="px-4 py-3 text-right">Sisa Stok</th>
                                <th scope="col" class="px-4 py-3 text-right">Stok Min.</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-surface">
                            @foreach ($stocks as $product)
                                <tr class="hover:bg-surface-subtle">
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-secondary">{{ $product->code }}</td>
                                    <td class="px-4 py-3 font-medium text-ink">{{ $product->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">Rp {{ number_format($product->selling_price, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $product->isLowStock() ? 'text-rose-700' : 'text-ink' }}">{{ number_format($product->stock, 0, ',', '.') }} pcs</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-secondary">{{ number_format($product->minimum_stock, 0, ',', '.') }} pcs</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($product->isLowStock())
                                            <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800">Stok Menipis</span>
                                        @else
                                            <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aman</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-line md:hidden">
                    @foreach ($stocks as $product)
                        <div class="flex items-start justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <p class="font-mono text-xs text-ink-muted">{{ $product->code }}</p>
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                                <p class="mt-0.5 text-xs tabular-nums text-ink-secondary">
                                    Rp {{ number_format($product->selling_price, 0, ',', '.') }} · Min. {{ $product->minimum_stock }} pcs
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="text-sm font-bold tabular-nums {{ $product->isLowStock() ? 'text-rose-700' : 'text-ink' }}">
                                    {{ number_format($product->stock, 0, ',', '.') }} pcs
                                </span>
                                @if ($product->isLowStock())
                                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-800">Stok Menipis</span>
                                @else
                                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Aman</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($stocks->hasPages())
                    <div class="border-t border-line px-4 py-3">{{ $stocks->links() }}</div>
                @endif
            @endif
        @else
            @php
                $canExportClustering = $selectedRun !== null && $clusterResults !== null && $clusterResults->isNotEmpty();
            @endphp
            <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-end lg:justify-between">
                <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-end">
                    <input type="hidden" name="tab" value="clustering">
                    <div class="min-w-0">
                        <label for="run" class="block text-xs font-semibold text-ink-secondary">Hasil Sebelumnya</label>
                        <select
                            id="run"
                            name="run"
                            class="mt-1 min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                        >
                            @forelse ($runs as $runOption)
                                <option value="{{ $runOption->id }}" @selected($selectedRun && $selectedRun->id === $runOption->id)>
                                    {{ $runOption->start_date->format('d/m/Y') }} – {{ $runOption->end_date->format('d/m/Y') }} ({{ $runOption->created_at->format('d/m/Y H:i') }})
                                </option>
                            @empty
                                <option value="">Belum ada hasil kelompok barang</option>
                            @endforelse
                        </select>
                    </div>
                    <div>
                        <label for="label" class="block text-xs font-semibold text-ink-secondary">Kelompok</label>
                        <select
                            id="label"
                            name="label"
                            class="mt-1 min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                        >
                            <option value="all" @selected($labelFilter === 'all')>Semua Kelompok</option>
                            @foreach (ClusterLabel::cases() as $case)
                                <option value="{{ $case->value }}" @selected($labelFilter === $case->value)>{{ $case->displayName() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button
                        type="submit"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-2 text-sm font-semibold text-ink hover:bg-canvas"
                    >
                        Terapkan
                    </button>
                </form>

                <div class="flex flex-col items-start gap-1 lg:items-end">
                    @if ($canExportClustering)
                        <a
                            href="{{ route('reports.export', ['tab' => 'clustering', 'run' => $selectedRun->id, 'label' => $labelFilter]) }}"
                            class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </a>
                    @else
                        <button
                            type="button"
                            disabled
                            aria-disabled="true"
                            class="inline-flex min-h-10 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg border border-line bg-canvas px-4 py-2 text-sm font-semibold text-ink-muted sm:w-auto"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4" />
                            </svg>
                            <span>Unduh CSV</span>
                        </button>
                        <p class="text-xs text-ink-muted">Belum ada data kelompok barang untuk diunduh.</p>
                    @endif
                </div>
            </div>

            @if (! $selectedRun)
                <div class="p-6">
                    <x-empty-state
                        icon="cluster"
                        title="Belum ada laporan kelompok barang"
                        description="Jalankan Kelompokkan Barang terlebih dahulu agar laporan dapat dilihat dan diunduh."
                    >
                        <a
                            href="{{ route('clustering.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                        >
                            Buka Kelompok Barang
                        </a>
                    </x-empty-state>
                </div>
            @else
                <dl class="grid grid-cols-1 divide-y divide-line border-b border-line bg-surface-subtle sm:grid-cols-2 lg:grid-cols-4 lg:divide-y-0 lg:divide-x">
                    <div class="px-5 py-3.5">
                        <dt class="text-xs font-semibold text-emerald-800">{{ ClusterLabel::Fast->displayName() }}</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-emerald-800">{{ number_format($clusterSummary['fast'], 0, ',', '.') }} barang</dd>
                        <p class="mt-1 text-xs text-ink-secondary">{{ ClusterLabel::Fast->advice() }}</p>
                    </div>
                    <div class="px-5 py-3.5 sm:border-l sm:border-line lg:border-l-0">
                        <dt class="text-xs font-semibold text-amber-800">{{ ClusterLabel::Medium->displayName() }}</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-amber-800">{{ number_format($clusterSummary['medium'], 0, ',', '.') }} barang</dd>
                        <p class="mt-1 text-xs text-ink-secondary">{{ ClusterLabel::Medium->advice() }}</p>
                    </div>
                    <div class="px-5 py-3.5">
                        <dt class="text-xs font-semibold text-slate-700">{{ ClusterLabel::Slow->displayName() }}</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-slate-700">{{ number_format($clusterSummary['slow'], 0, ',', '.') }} barang</dd>
                        <p class="mt-1 text-xs text-ink-secondary">{{ ClusterLabel::Slow->advice() }}</p>
                    </div>
                    <div class="px-5 py-3.5 sm:border-l sm:border-line lg:border-l-0">
                        <dt class="text-xs font-semibold text-ink-secondary">Kesesuaian Pemilik</dt>
                        <dd class="mt-0.5 text-lg font-bold tabular-nums text-ink">
                            {{ $clusterSummary['validation_percentage'] !== null ? number_format($clusterSummary['validation_percentage'], 1, ',', '.').'%' : 'Belum dinilai' }}
                        </dd>
                        <p class="mt-1 text-xs text-ink-secondary">Hasil penilaian di halaman Kelompok Barang.</p>
                    </div>
                </dl>

                @if ($clusterResults->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            icon="search"
                            title="Tidak ada barang pada kelompok ini"
                            description="Pilih kelompok lain untuk melihat daftar barang."
                        >
                            <a
                                href="{{ route('reports.index', ['tab' => 'clustering', 'run' => $selectedRun->id]) }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Tampilkan Semua Kelompok
                            </a>
                        </x-empty-state>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Kode</th>
                                    <th scope="col" class="px-4 py-3">Nama Barang</th>
                                    <th scope="col" class="px-4 py-3 text-right">Terjual</th>
                                    <th scope="col" class="px-4 py-3 text-right">Jumlah Nota</th>
                                    <th scope="col" class="px-4 py-3 text-right">Total Penjualan</th>
                                    <th scope="col" class="px-4 py-3">Kelompok</th>
                                    <th scope="col" class="px-4 py-3">Penilaian Pemilik</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($clusterResults as $result)
                                    <tr class="hover:bg-surface-subtle">
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-secondary">{{ $result->product->code }}</td>
                                        <td class="px-4 py-3 font-medium text-ink">{{ $result->product->name }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">{{ number_format($result->total_quantity, 0, ',', '.') }} pcs</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">{{ number_format($result->frequency, 0, ',', '.') }} nota</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">Rp {{ number_format($result->revenue, 0, ',', '.') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $result->label->badgeClasses() }}">
                                                {{ $result->label->displayName() }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @if ($result->is_valid === true)
                                                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Sesuai</span>
                                            @elseif ($result->is_valid === false)
                                                <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-800">Tidak Sesuai</span>
                                            @else
                                                <span class="inline-flex rounded-full border border-line bg-surface-subtle px-2.5 py-0.5 text-xs font-medium text-ink-muted">Belum Dinilai</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-line md:hidden">
                        @foreach ($clusterResults as $result)
                            <div class="flex flex-col gap-2 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs text-ink-muted">{{ $result->product->code }}</p>
                                        <p class="font-semibold text-ink">{{ $result->product->name }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $result->label->badgeClasses() }}">
                                        {{ $result->label->displayName() }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums text-ink-secondary">
                                    <span>{{ number_format($result->total_quantity, 0, ',', '.') }} pcs · {{ number_format($result->frequency, 0, ',', '.') }} nota · Rp {{ number_format($result->revenue, 0, ',', '.') }}</span>
                                    @if ($result->is_valid === true)
                                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-medium text-emerald-800">Sesuai</span>
                                    @elseif ($result->is_valid === false)
                                        <span class="rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 font-medium text-rose-800">Tidak Sesuai</span>
                                    @else
                                        <span class="rounded-full border border-line bg-surface-subtle px-2 py-0.5 font-medium text-ink-muted">Belum Dinilai</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($clusterResults->hasPages())
                        <div class="border-t border-line px-4 py-3">{{ $clusterResults->links() }}</div>
                    @endif
                @endif
            @endif
        @endif
    </div>
@endsection
