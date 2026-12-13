@php
    use App\Enums\ClusterLabel;
@endphp

@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', auth()->user()->isOwner() ? 'Ringkasan stok, penjualan, kelompok barang, dan barang yang perlu segera dibeli.' : 'Ringkasan stok, penjualan, dan barang yang perlu segera dibeli.')

@section('actions')
    <a
        href="{{ route('sales.create') }}"
        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
    >
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14" />
        </svg>
        <span>Catat Penjualan</span>
    </a>
@endsection

@section('content')
    <section aria-labelledby="restock-priority-heading" class="mb-6 rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-col gap-2 border-b border-line p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="restock-priority-heading" class="text-base font-semibold text-ink">Perlu Segera Dibeli</h2>
                <p class="text-sm text-ink-secondary">Barang dengan stok 5 pcs atau kurang, diurutkan mulai dari barang Laris.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex w-fit items-center rounded-full border {{ $lowStockCount > 0 ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }} px-3 py-1 text-xs font-semibold tabular-nums">
                    {{ $lowStockCount > 0 ? $lowStockCount.' barang menipis' : 'Semua stok aman' }}
                </span>
                @if ($lowStockCount > 0)
                    <a
                        href="{{ route('stocks.index', ['filter' => 'low']) }}"
                        class="text-xs font-semibold text-brand-700 hover:text-brand-800"
                    >
                        Lihat semua
                    </a>
                @endif
            </div>
        </div>

        @if ($lowStockProducts->isEmpty())
            <div class="p-5 sm:p-6">
                @if ($activeProductCount === 0)
                    <x-empty-state
                        icon="catalog"
                        title="Belum ada data barang"
                        description="Tambahkan barang atau impor CSV barang terlebih dahulu agar stok dan barang yang perlu dibeli dapat dipantau."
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
                @else
                    <x-empty-state
                        icon="check"
                        tone="positive"
                        title="Semua stok dalam kondisi aman"
                        description="Tidak ada barang aktif dengan sisa stok 5 pcs atau kurang saat ini."
                    >
                        <a
                            href="{{ route('stocks.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Lihat Pemantauan Stok
                        </a>
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                        <tr>
                            <th scope="col" class="px-5 py-3">Barang</th>
                            <th scope="col" class="px-5 py-3">Kelompok</th>
                            <th scope="col" class="px-5 py-3 text-right">Sisa Stok</th>
                            <th scope="col" class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($lowStockProducts as $product)
                            @php
                                $clusterLabel = $clusterLabelsByProduct->get($product->id);
                            @endphp
                            <tr class="hover:bg-surface-subtle">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-ink">{{ $product->name }}</p>
                                    <p class="font-mono text-xs text-ink-muted">{{ $product->code }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3">
                                    @if ($clusterLabel)
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $clusterLabel->badgeClasses() }}">
                                            {{ $clusterLabel->displayName() }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-line bg-surface-subtle px-2.5 py-0.5 text-xs font-medium text-ink-secondary">
                                            Belum Dikelompokkan
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-bold tabular-nums text-rose-700">
                                    {{ number_format($product->stock, 0, ',', '.') }} pcs
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <a
                                        href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
                                        class="inline-flex rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100"
                                    >
                                        Isi Stok
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line md:hidden">
                @foreach ($lowStockProducts as $product)
                    @php
                        $clusterLabel = $clusterLabelsByProduct->get($product->id);
                    @endphp
                    <div class="flex flex-col gap-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs text-ink-muted">{{ $product->code }}</p>
                                <p class="font-semibold text-ink">{{ $product->name }}</p>
                            </div>
                            <span class="shrink-0 font-bold tabular-nums text-rose-700">
                                {{ number_format($product->stock, 0, ',', '.') }} pcs
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            @if ($clusterLabel)
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $clusterLabel->badgeClasses() }}">
                                    {{ $clusterLabel->displayName() }}
                                </span>
                            @else
                                <span class="inline-flex rounded-full border border-line bg-surface-subtle px-2.5 py-0.5 text-xs font-medium text-ink-secondary">
                                    Belum Dikelompokkan
                                </span>
                            @endif
                            <a
                                href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
                                class="inline-flex min-h-9 items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-900 hover:bg-emerald-100"
                            >
                                Isi Stok
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section aria-label="Ringkasan operasional" class="overflow-hidden rounded-xl border border-line bg-surface shadow-card">
        <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x">
            <div class="p-5">
                <dt class="text-xs font-semibold text-ink-secondary">Barang Aktif</dt>
                <dd class="mt-1.5 text-2xl font-bold tracking-tight text-ink tabular-nums">
                    {{ number_format($activeProductCount, 0, ',', '.') }}
                    <span class="text-sm font-medium text-ink-muted">item</span>
                </dd>
            </div>

            <div class="p-5 sm:border-l sm:border-line lg:border-l-0">
                <dt class="text-xs font-semibold text-ink-secondary">Stok Menipis (&le; 5 pcs)</dt>
                <dd class="mt-1.5 text-2xl font-bold tracking-tight tabular-nums {{ $lowStockCount > 0 ? 'text-rose-700' : 'text-ink' }}">
                    {{ number_format($lowStockCount, 0, ',', '.') }}
                    <span class="text-sm font-medium text-ink-muted">item</span>
                </dd>
            </div>

            <div class="p-5 sm:border-t sm:border-line lg:border-t-0">
                <dt class="text-xs font-semibold text-ink-secondary">Penjualan Bulan Ini</dt>
                <dd class="mt-1.5 text-2xl font-bold tracking-tight text-ink tabular-nums">
                    {{ number_format($monthlySalesCount, 0, ',', '.') }}
                    <span class="text-sm font-medium text-ink-muted">nota</span>
                </dd>
                <p class="mt-0.5 text-xs tabular-nums text-ink-muted">{{ number_format($monthlyQuantitySold, 0, ',', '.') }} pcs terjual</p>
            </div>

            <div class="p-5 sm:border-t sm:border-l sm:border-line lg:border-t-0 lg:border-l-0">
                <dt class="text-xs font-semibold text-ink-secondary">Total Penjualan Bulan Ini</dt>
                <dd class="mt-1.5 text-2xl font-bold tracking-tight text-ink tabular-nums">
                    Rp {{ number_format($monthlyRevenue, 0, ',', '.') }}
                </dd>
                <p class="mt-0.5 text-xs text-ink-muted">Hanya menghitung nota aktif</p>
            </div>
        </dl>
    </section>

    @if (auth()->user()->isOwner())
        <section aria-labelledby="clustering-summary-heading" class="mt-6 rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="clustering-summary-heading" class="text-base font-semibold text-ink">Kelompok Barang Terakhir</h2>
                @if ($latestRun)
                    <p class="mt-0.5 text-sm text-ink-secondary">
                        Periode {{ $latestRun->start_date->format('d/m/Y') }} – {{ $latestRun->end_date->format('d/m/Y') }}.
                    </p>
                @else
                    <p class="mt-0.5 text-sm text-ink-secondary">Belum ada hasil kelompok barang.</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('clustering.index') }}"
                    class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                >
                    Buka Kelompok Barang
                </a>
                <a
                    href="{{ route('reports.index') }}"
                    class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                >
                    Lihat Laporan
                </a>
            </div>
        </div>

        @if ($latestRun)
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg border border-line bg-surface-subtle p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ ClusterLabel::Fast->badgeClasses() }}">
                            {{ ClusterLabel::Fast->displayName() }}
                        </span>
                        <span class="text-base font-bold tabular-nums text-ink">{{ number_format($clusterCounts[ClusterLabel::Fast->value], 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-secondary">{{ ClusterLabel::Fast->advice() }}</p>
                </div>

                <div class="rounded-lg border border-line bg-surface-subtle p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ ClusterLabel::Medium->badgeClasses() }}">
                            {{ ClusterLabel::Medium->displayName() }}
                        </span>
                        <span class="text-base font-bold tabular-nums text-ink">{{ number_format($clusterCounts[ClusterLabel::Medium->value], 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-secondary">{{ ClusterLabel::Medium->advice() }}</p>
                </div>

                <div class="rounded-lg border border-line bg-surface-subtle p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ ClusterLabel::Slow->badgeClasses() }}">
                            {{ ClusterLabel::Slow->displayName() }}
                        </span>
                        <span class="text-base font-bold tabular-nums text-ink">{{ number_format($clusterCounts[ClusterLabel::Slow->value], 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-secondary">{{ ClusterLabel::Slow->advice() }}</p>
                </div>

                <div class="rounded-lg border border-line bg-surface-subtle p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex rounded-full border border-line bg-surface px-2.5 py-0.5 text-xs font-semibold text-ink-secondary">
                            Tidak Terjual
                        </span>
                        <span class="text-base font-bold tabular-nums text-ink">{{ number_format($unsoldCount, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-secondary">Periksa apakah masih perlu dijual.</p>
                </div>
            </div>

            @if ($validationPercentage !== null)
                <div class="mt-3 flex items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/60 px-3.5 py-2 text-xs text-emerald-900">
                    <span class="font-semibold">Kesesuaian Penilaian Pemilik</span>
                    <span class="tabular-nums font-bold">
                        {{ number_format($validationPercentage, 1, ',', '.') }}%
                        <span class="font-normal text-ink-secondary">({{ $validationEvaluated }} dinilai)</span>
                    </span>
                </div>
            @endif
        @endif
        </section>
    @endif
@endsection
