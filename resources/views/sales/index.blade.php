@extends('layouts.app')

@section('title', 'Penjualan')
@section('subtitle', 'Riwayat nota penjualan dan pembatalan transaksi Toko Kelontong IOK.')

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
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <form method="GET" action="{{ route('sales.index') }}" class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center">
            <div class="min-w-0 flex-1">
                <label for="search" class="sr-only">Cari nomor nota</label>
                <input
                    id="search"
                    name="search"
                    type="search"
                    value="{{ $search }}"
                    placeholder="Cari nomor nota (mis. TRX-...)"
                    class="block min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700"
                >
            </div>
            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <div class="sm:w-38">
                    <x-date-input name="start_date" id="sales_start_date" :value="$startDate" :compact="true" aria-label="Dari tanggal" />
                </div>
                <span class="hidden text-xs text-ink-muted sm:inline">s/d</span>
                <div class="sm:w-38">
                    <x-date-input name="end_date" id="sales_end_date" :value="$endDate" :compact="true" aria-label="Sampai tanggal" />
                </div>
                <select
                    name="status"
                    aria-label="Status nota"
                    class="min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                >
                    <option value="all" @selected($status === 'all')>Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
                </select>
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-10 flex-1 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-2 text-sm font-semibold text-ink hover:bg-canvas sm:flex-none"
                    >
                        Tampilkan
                    </button>
                    @if ($search !== '' || $status !== 'all' || $startDate !== '' || $endDate !== '')
                        <a
                            href="{{ route('sales.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg px-3 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if ($sales->isEmpty())
            <div class="p-6">
                @if ($search !== '' || $status !== 'all' || $startDate !== '' || $endDate !== '')
                    <x-empty-state
                        icon="search"
                        title="Nota penjualan tidak ditemukan"
                        description="Ubah pilihan tanggal, status nota, atau nomor nota yang dicari."
                    >
                        <a
                            href="{{ route('sales.index') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Tampilkan Semua
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="receipt"
                        title="Belum ada nota penjualan"
                        description="Catat penjualan harian atau impor data transaksi CSV untuk memperbarui stok."
                    >
                        <a
                            href="{{ route('sales.create') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                        >
                            Catat Penjualan Pertama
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
                            <th scope="col" class="px-4 py-3">Nomor Nota</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3 text-right">Jenis Barang</th>
                            <th scope="col" class="px-4 py-3 text-right">Total</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($sales as $sale)
                            <tr class="hover:bg-surface-subtle">
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-ink">
                                    {{ $sale->transaction_number }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-secondary">
                                    {{ $sale->sale_date->format('d/m/Y') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-secondary">
                                    {{ $sale->items_count }} barang
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $sale->isCancelled() ? 'text-ink-muted line-through' : 'text-ink' }}">
                                    Rp {{ number_format($sale->total, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($sale->isCancelled())
                                        <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-800">
                                            Dibatalkan
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                            Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a
                                            href="{{ route('sales.show', $sale) }}"
                                            class="rounded-md border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                                        >
                                            Detail
                                        </a>
                                        @if (! $sale->isCancelled())
                                            <form
                                                method="POST"
                                                action="{{ route('sales.cancel', $sale) }}"
                                                data-confirm="Batalkan nota {{ $sale->transaction_number }}? Jika nota berasal dari penjualan aktif, stok barang akan dikembalikan."
                                            >
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100"
                                                >
                                                    Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line md:hidden">
                @foreach ($sales as $sale)
                    <div class="flex flex-col gap-2.5 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-mono text-xs font-semibold text-ink">{{ $sale->transaction_number }}</p>
                                <p class="text-xs text-ink-muted">{{ $sale->sale_date->format('d/m/Y') }} · {{ $sale->items_count }} barang</p>
                            </div>
                            @if ($sale->isCancelled())
                                <span class="shrink-0 rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-800">Dibatalkan</span>
                            @else
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                            @endif
                        </div>
                        <p class="text-base font-bold tabular-nums {{ $sale->isCancelled() ? 'text-ink-muted line-through' : 'text-ink' }}">
                            Rp {{ number_format($sale->total, 0, ',', '.') }}
                        </p>
                        <div class="flex items-center gap-2 pt-1">
                            <a
                                href="{{ route('sales.show', $sale) }}"
                                class="flex min-h-10 flex-1 items-center justify-center rounded-lg border border-line-strong bg-surface px-3 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Detail Nota
                            </a>
                            @if (! $sale->isCancelled())
                                <form
                                    method="POST"
                                    action="{{ route('sales.cancel', $sale) }}"
                                    class="flex-1"
                                    data-confirm="Batalkan nota {{ $sale->transaction_number }}? Jika nota berasal dari penjualan aktif, stok barang akan dikembalikan."
                                >
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex min-h-10 w-full items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-800"
                                    >
                                        Batalkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($sales->hasPages())
                <div class="border-t border-line px-4 py-3">
                    {{ $sales->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
