@extends('layouts.app')

@section('title', 'Detail Nota '.$sale->transaction_number)
@section('subtitle', 'Tanggal transaksi '.$sale->sale_date->format('d/m/Y').'.')

@section('actions')
    <a
        href="{{ route('sales.index') }}"
        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-medium text-ink-secondary hover:bg-canvas hover:text-ink"
    >
        Kembali ke Penjualan
    </a>
    @if (! $sale->isCancelled())
        <form
            method="POST"
            action="{{ route('sales.cancel', $sale) }}"
            data-confirm="Batalkan nota {{ $sale->transaction_number }}? Nota tidak akan dihitung dalam laporan maupun kelompok barang, dan stok akan dikembalikan jika nota ini memotong stok."
        >
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-800 transition hover:bg-rose-100"
            >
                Batalkan Nota
            </button>
        </form>
    @endif
@endsection

@section('content')
    <div class="rounded-xl border border-line bg-surface shadow-card">
        <div class="flex flex-col gap-3 border-b border-line p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="truncate font-mono text-sm font-bold text-ink">{{ $sale->transaction_number }}</p>
                <p class="mt-0.5 text-sm text-ink-secondary">
                    Tanggal: {{ $sale->sale_date->format('d/m/Y') }}
                    @if ($sale->isCancelled())
                        · Dibatalkan pada {{ $sale->cancelled_at->format('d/m/Y H:i') }}
                    @endif
                </p>
            </div>
            <div>
                @if ($sale->isCancelled())
                    <span class="inline-flex rounded-full border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-800">
                        Dibatalkan
                    </span>
                @else
                    <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                        Aktif
                    </span>
                @endif
            </div>
        </div>

        <div class="hidden overflow-x-auto sm:block">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                    <tr>
                        <th scope="col" class="px-5 py-3">Kode</th>
                        <th scope="col" class="px-5 py-3">Nama Barang</th>
                        <th scope="col" class="px-5 py-3 text-right">Jumlah</th>
                        <th scope="col" class="px-5 py-3 text-right">Harga Satuan</th>
                        <th scope="col" class="px-5 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line bg-surface">
                    @foreach ($sale->items as $item)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-secondary">
                                {{ $item->product->code }}
                            </td>
                            <td class="px-5 py-3 font-medium text-ink">
                                {{ $item->product->name }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-ink">
                                {{ number_format($item->quantity, 0, ',', '.') }} pcs
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-ink">
                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums text-ink">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line bg-surface-subtle">
                    <tr>
                        <td colspan="4" class="px-5 py-3.5 text-right text-sm font-semibold text-ink-secondary">Total Nota</td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-base font-bold tabular-nums {{ $sale->isCancelled() ? 'text-ink-muted line-through' : 'text-ink' }}">
                            Rp {{ number_format($sale->total, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="divide-y divide-line sm:hidden">
            @foreach ($sale->items as $item)
                <div class="flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="font-mono text-xs text-ink-muted">{{ $item->product->code }}</p>
                        <p class="font-semibold text-ink">{{ $item->product->name }}</p>
                        <p class="mt-0.5 text-xs tabular-nums text-ink-secondary">
                            {{ number_format($item->quantity, 0, ',', '.') }} pcs &times; Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                        </p>
                    </div>
                    <span class="shrink-0 text-sm font-semibold tabular-nums text-ink">
                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                    </span>
                </div>
            @endforeach
            <div class="flex items-center justify-between bg-surface-subtle px-4 py-3.5">
                <span class="text-sm font-semibold text-ink-secondary">Total Nota</span>
                <span class="text-base font-bold tabular-nums {{ $sale->isCancelled() ? 'text-ink-muted line-through' : 'text-ink' }}">
                    Rp {{ number_format($sale->total, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>
@endsection
