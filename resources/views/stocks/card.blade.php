@extends('layouts.app')

@section('title', 'Kartu Stok: '.$product->name)
@section('subtitle', 'Kode '.$product->code.' · Sisa stok saat ini: '.number_format($product->stock, 0, ',', '.').' pcs (Minimum: '.$product->minimum_stock.' pcs).')

@section('actions')
    <a
        href="{{ route('stocks.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
    >
        Kembali ke Stok
    </a>
    @if ($product->is_active)
        <a
            href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
            class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card hover:bg-brand-800"
        >
            Tambah Stok Masuk
        </a>
    @endif
@endsection

@section('content')
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-col gap-3 border-b border-line p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-semibold text-ink">Riwayat Perubahan Stok</span>
                @if ($product->isLowStock() && $product->is_active)
                    <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-800">Stok Menipis</span>
                @endif
            </div>

            <form method="GET" action="{{ route('stocks.card', $product) }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <div class="sm:w-38">
                    <x-date-input name="start_date" id="card_start_date" :value="$startDate" :compact="true" aria-label="Dari tanggal" />
                </div>
                <span class="hidden text-xs text-ink-muted sm:inline">s/d</span>
                <div class="sm:w-38">
                    <x-date-input name="end_date" id="card_end_date" :value="$endDate" :compact="true" aria-label="Sampai tanggal" />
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
                            href="{{ route('stocks.card', $product) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg px-2.5 py-1.5 text-xs font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($movements->isEmpty())
            <div class="p-6">
                @if ($startDate !== '' || $endDate !== '')
                    <x-empty-state
                        icon="search"
                        title="Tidak ada perubahan stok pada rentang tanggal ini"
                        description="Ubah rentang tanggal atau tampilkan seluruh riwayat barang ini."
                    >
                        <a
                            href="{{ route('stocks.card', $product) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                        >
                            Tampilkan Semua
                        </a>
                    </x-empty-state>
                @else
                    <x-empty-state
                        icon="clock"
                        title="Belum ada riwayat perubahan stok"
                        description="Stok awal, barang masuk, penjualan, dan pembatalan nota akan otomatis tercatat di sini."
                    >
                        @if ($product->is_active)
                            <a
                                href="{{ route('stock-entries.index', ['product_id' => $product->id]) }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                            >
                                Catat Barang Masuk
                            </a>
                        @endif
                    </x-empty-state>
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto sm:block">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                        <tr>
                            <th scope="col" class="px-4 py-3">Waktu</th>
                            <th scope="col" class="px-4 py-3">Jenis Perubahan</th>
                            <th scope="col" class="px-4 py-3">Keterangan</th>
                            <th scope="col" class="px-4 py-3 text-right">Perubahan</th>
                            <th scope="col" class="px-4 py-3 text-right">Saldo Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-surface">
                        @foreach ($movements as $movement)
                            <tr class="hover:bg-surface-subtle">
                                <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-secondary">
                                    {{ $movement->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-ink">
                                    {{ $movement->type->label() }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-secondary">
                                    {{ $movement->reference ?? '—' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums {{ $movement->quantity >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                    {{ $movement->quantity >= 0 ? '+' : '' }}{{ number_format($movement->quantity, 0, ',', '.') }} pcs
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">
                                    {{ number_format($movement->balance, 0, ',', '.') }} pcs
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-line sm:hidden">
                @foreach ($movements as $movement)
                    <div class="flex items-start justify-between gap-3 p-4">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $movement->type->label() }}</p>
                            <p class="mt-0.5 text-xs tabular-nums text-ink-muted">{{ $movement->created_at->format('d/m/Y H:i') }}</p>
                            @if ($movement->reference)
                                <p class="mt-0.5 truncate font-mono text-xs text-ink-secondary">{{ $movement->reference }}</p>
                            @endif
                        </div>
                        <div class="shrink-0 text-right tabular-nums">
                            <p class="text-sm font-bold {{ $movement->quantity >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $movement->quantity >= 0 ? '+' : '' }}{{ number_format($movement->quantity, 0, ',', '.') }} pcs
                            </p>
                            <p class="text-xs text-ink-secondary">Saldo: {{ number_format($movement->balance, 0, ',', '.') }} pcs</p>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($movements->hasPages())
                <div class="border-t border-line px-4 py-3">
                    {{ $movements->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
