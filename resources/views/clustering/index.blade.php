@php
    use App\Enums\ClusterLabel;

    $totalClustered = array_sum($counts);
    $unsoldCount = $unsoldProducts->count();
    $totalProductsEvaluated = max(1, $totalClustered + $unsoldCount);
    $canRunKMeans = (bool) ($periodStatus['can_run'] ?? false);

    $barSeries = [
        [
            'label' => ClusterLabel::Fast->displayName(),
            'advice' => ClusterLabel::Fast->advice(),
            'count' => $counts[ClusterLabel::Fast->value] ?? 0,
            'barClass' => 'bg-emerald-600',
            'badgeClass' => ClusterLabel::Fast->badgeClasses(),
        ],
        [
            'label' => ClusterLabel::Medium->displayName(),
            'advice' => ClusterLabel::Medium->advice(),
            'count' => $counts[ClusterLabel::Medium->value] ?? 0,
            'barClass' => 'bg-amber-500',
            'badgeClass' => ClusterLabel::Medium->badgeClasses(),
        ],
        [
            'label' => ClusterLabel::Slow->displayName(),
            'advice' => ClusterLabel::Slow->advice(),
            'count' => $counts[ClusterLabel::Slow->value] ?? 0,
            'barClass' => 'bg-slate-500',
            'badgeClass' => ClusterLabel::Slow->badgeClasses(),
        ],
        [
            'label' => 'Tidak Terjual',
            'advice' => 'Periksa apakah masih perlu dijual.',
            'count' => $unsoldCount,
            'barClass' => 'bg-line-strong',
            'badgeClass' => 'bg-surface-subtle text-ink-secondary border-line',
        ],
    ];
@endphp

@extends('layouts.app')

@section('title', 'Kelompok Barang')
@section('subtitle', 'Lihat barang yang laris, sedang, dan kurang laris untuk membantu keputusan belanja stok.')

@section('content')
    <div class="flex flex-col gap-6">
        <section aria-labelledby="clustering-period-heading" class="rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <form
                    method="POST"
                    action="{{ route('clustering.run') }}"
                    data-kmeans-form
                    data-check-url="{{ route('clustering.check-period') }}"
                    class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-3 sm:items-end"
                >
                    @csrf
                    <div class="min-w-0">
                        <label for="start_date" class="block text-xs font-semibold text-ink-secondary">Tanggal Awal</label>
                        <div class="mt-1">
                            <x-date-input
                                id="start_date"
                                name="start_date"
                                :value="old('start_date', $defaultStartDate)"
                                :required="true"
                                :has-error="$errors->has('start_date')"
                            />
                        </div>
                        @error('start_date')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="min-w-0">
                        <label for="end_date" class="block text-xs font-semibold text-ink-secondary">Tanggal Akhir</label>
                        <div class="mt-1">
                            <x-date-input
                                id="end_date"
                                name="end_date"
                                :value="old('end_date', $defaultEndDate)"
                                :required="true"
                                :has-error="$errors->has('end_date')"
                            />
                        </div>
                        @error('end_date')
                            <p class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        data-kmeans-submit
                        @if (! $canRunKMeans) disabled aria-disabled="true" @endif
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-lg px-5 py-2 text-sm font-semibold shadow-card transition {{ $canRunKMeans ? 'bg-brand-700 text-white hover:bg-brand-800' : 'cursor-not-allowed border border-line bg-canvas text-ink-muted' }}"
                    >
                        Kelompokkan Barang
                    </button>
                </form>

                @if ($runs->isNotEmpty())
                    <form method="GET" action="{{ route('clustering.index') }}" class="flex min-w-0 flex-col gap-1 lg:w-72">
                        <label for="run" class="text-xs font-semibold text-ink-secondary">Hasil Sebelumnya</label>
                        <select
                            id="run"
                            name="run"
                            onchange="this.form.submit()"
                            class="min-h-11 w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink focus:border-brand-700"
                        >
                            @foreach ($runs as $runOption)
                                <option value="{{ $runOption->id }}" @selected($selectedRun && $selectedRun->id === $runOption->id)>
                                    {{ $runOption->start_date->format('d/m/Y') }} – {{ $runOption->end_date->format('d/m/Y') }} ({{ $runOption->created_at->format('d/m/Y H:i') }})
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            <div
                data-kmeans-status
                role="status"
                aria-live="polite"
                class="mt-4 rounded-lg border px-3.5 py-2.5 text-xs font-medium {{ $canRunKMeans ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}"
            >
                @if ($canRunKMeans)
                    {{ number_format($periodStatus['sold_products'], 0, ',', '.') }} barang terjual pada periode ini. Siap dikelompokkan.
                @else
                    {{ number_format($periodStatus['sold_products'], 0, ',', '.') }} barang terjual pada periode ini ({{ number_format($periodStatus['distinct_points'], 0, ',', '.') }} pola penjualan berbeda). Minimal perlu 3 barang dengan penjualan berbeda agar bisa dikelompokkan.
                @endif
            </div>

            <p id="clustering-period-heading" class="mt-2.5 text-xs text-ink-muted">
                Bawaan 3 bulan terakhir. Nota batal tidak dihitung dan hasil mengikuti periode yang dipilih.
            </p>
        </section>

        @if (! $selectedRun)
            <section class="rounded-xl border border-line bg-surface p-5 shadow-card sm:p-6">
                <x-empty-state
                    icon="cluster"
                    title="Belum ada hasil kelompok barang"
                    description="Setelah minimal 3 barang memiliki penjualan berbeda pada periode terpilih, klik Kelompokkan Barang."
                >
                    <a
                        href="{{ route('sales.create') }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"
                    >
                        Catat Penjualan
                    </a>
                    <a
                        href="{{ route('imports.index') }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                    >
                        Impor CSV
                    </a>
                </x-empty-state>
            </section>
        @else
            <section aria-label="Ringkasan kelompok barang" class="overflow-hidden rounded-xl border border-line bg-surface shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-subtle px-5 py-3 text-xs text-ink-secondary">
                    <span>
                        Periode penjualan: <strong class="font-semibold text-ink">{{ $selectedRun->start_date->format('d/m/Y') }} – {{ $selectedRun->end_date->format('d/m/Y') }}</strong>
                    </span>
                    <span class="tabular-nums">
                        Diperbarui {{ $selectedRun->created_at->format('d/m/Y H:i') }}
                    </span>
                </div>
                <dl class="grid grid-cols-1 divide-y divide-line sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-5 lg:divide-x">
                    <div class="p-4 sm:p-5">
                        <dt class="text-xs font-semibold text-emerald-800">{{ ClusterLabel::Fast->displayName() }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-ink">
                            {{ number_format($counts[ClusterLabel::Fast->value], 0, ',', '.') }}
                            <span class="text-xs font-medium text-ink-muted">barang</span>
                        </dd>
                        <p class="mt-1.5 text-xs text-ink-secondary">{{ ClusterLabel::Fast->advice() }}</p>
                    </div>
                    <div class="p-4 sm:border-l sm:border-line sm:p-5 lg:border-l-0">
                        <dt class="text-xs font-semibold text-amber-800">{{ ClusterLabel::Medium->displayName() }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-ink">
                            {{ number_format($counts[ClusterLabel::Medium->value], 0, ',', '.') }}
                            <span class="text-xs font-medium text-ink-muted">barang</span>
                        </dd>
                        <p class="mt-1.5 text-xs text-ink-secondary">{{ ClusterLabel::Medium->advice() }}</p>
                    </div>
                    <div class="p-4 sm:border-t sm:border-line sm:p-5 lg:border-t-0">
                        <dt class="text-xs font-semibold text-slate-700">{{ ClusterLabel::Slow->displayName() }}</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-ink">
                            {{ number_format($counts[ClusterLabel::Slow->value], 0, ',', '.') }}
                            <span class="text-xs font-medium text-ink-muted">barang</span>
                        </dd>
                        <p class="mt-1.5 text-xs text-ink-secondary">{{ ClusterLabel::Slow->advice() }}</p>
                    </div>
                    <div class="p-4 sm:border-t sm:border-l sm:border-line sm:p-5 lg:border-t-0 lg:border-l-0">
                        <dt class="text-xs font-semibold text-ink-secondary">Tidak Terjual</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-ink">
                            {{ number_format($unsoldCount, 0, ',', '.') }}
                            <span class="text-xs font-medium text-ink-muted">barang</span>
                        </dd>
                        <p class="mt-1.5 text-xs text-ink-secondary">Periksa apakah masih perlu dijual.</p>
                    </div>
                    <div class="p-4 sm:col-span-2 sm:border-t sm:border-line sm:p-5 lg:col-span-1 lg:border-t-0">
                        <dt class="text-xs font-semibold text-brand-800">Kesesuaian Pemilik</dt>
                        <dd class="mt-1 text-2xl font-bold tabular-nums text-ink">
                            @if ($validationStats['percentage'] !== null)
                                {{ number_format($validationStats['percentage'], 1, ',', '.') }}%
                            @else
                                —
                            @endif
                        </dd>
                        <p class="mt-1.5 text-xs tabular-nums text-ink-muted">
                            {{ number_format($validationStats['valid'], 0, ',', '.') }} sesuai · {{ number_format($validationStats['invalid'], 0, ',', '.') }} tidak ({{ number_format($validationStats['evaluated'], 0, ',', '.') }}/{{ number_format($validationStats['total'], 0, ',', '.') }} dinilai)
                        </p>
                    </div>
                </dl>
            </section>

            <section aria-labelledby="distribution-chart-heading" class="rounded-xl border border-line bg-surface p-5 shadow-card">
                <h2 id="distribution-chart-heading" class="text-base font-semibold text-ink">Jumlah Barang per Kelompok</h2>
                <p class="mt-0.5 text-xs text-ink-secondary">Perbandingan jumlah barang aktif pada periode ini.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($barSeries as $series)
                        @php
                            $pct = round(($series['count'] / $totalProductsEvaluated) * 100, 1);
                        @endphp
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2 text-xs">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 font-semibold {{ $series['badgeClass'] }}">
                                    {{ $series['label'] }}
                                </span>
                                <span class="font-semibold tabular-nums text-ink">
                                    {{ number_format($series['count'], 0, ',', '.') }} barang ({{ number_format($pct, 1, ',', '.') }}%)
                                </span>
                            </div>
                            <div class="h-3 w-full overflow-hidden rounded-full bg-canvas">
                                <div
                                    class="h-full rounded-full {{ $series['barClass'] }}"
                                    style="width: {{ max($series['count'] > 0 ? 2 : 0, $pct) }}%"
                                ></div>
                            </div>
                            <p class="mt-1 text-xs text-ink-muted">{{ $series['advice'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="results-table-heading" class="rounded-xl border border-line bg-surface shadow-card">
                <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 id="results-table-heading" class="text-base font-semibold text-ink">Daftar Kelompok Barang &amp; Penilaian Pemilik</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Tandai Sesuai atau Tidak Sesuai menurut pengalaman jualan di warung.</p>
                    </div>

                    <form method="GET" action="{{ route('clustering.index') }}" class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                        <input type="hidden" name="run" value="{{ $selectedRun->id }}">
                        <select
                            name="label"
                            aria-label="Filter kelompok"
                            class="min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                        >
                            <option value="all" @selected($labelFilter === 'all')>Semua Kelompok</option>
                            @foreach (ClusterLabel::cases() as $case)
                                <option value="{{ $case->value }}" @selected($labelFilter === $case->value)>{{ $case->displayName() }}</option>
                            @endforeach
                        </select>
                        <select
                            name="validation"
                            aria-label="Filter penilaian"
                            class="min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink focus:border-brand-700 sm:w-auto"
                        >
                            <option value="all" @selected($validationFilter === 'all')>Semua Penilaian</option>
                            <option value="pending" @selected($validationFilter === 'pending')>Belum Dinilai</option>
                            <option value="valid" @selected($validationFilter === 'valid')>Sesuai</option>
                            <option value="invalid" @selected($validationFilter === 'invalid')>Tidak Sesuai</option>
                        </select>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari barang..."
                            class="min-h-10 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-sm text-ink placeholder:text-ink-muted focus:border-brand-700 sm:w-44"
                        >
                        <button
                            type="submit"
                            class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface-subtle px-4 py-1.5 text-sm font-semibold text-ink hover:bg-canvas"
                        >
                            Saring
                        </button>
                    </form>
                </div>

                @if ($results->isEmpty())
                    <div class="p-6">
                        <x-empty-state
                            icon="search"
                            title="Tidak ada barang yang cocok"
                            description="Ubah pilihan kelompok, penilaian, atau kata kunci pencarian."
                        >
                            <a
                                href="{{ route('clustering.index', ['run' => $selectedRun->id]) }}"
                                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-line-strong bg-surface px-4 py-2 text-sm font-semibold text-ink-secondary hover:bg-canvas hover:text-ink"
                            >
                                Reset Saringan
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
                                    <th scope="col" class="px-4 py-3 text-right">Penilaian Pemilik</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                @foreach ($results as $result)
                                    <tr class="hover:bg-surface-subtle">
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-secondary">
                                            {{ $result->product->code }}
                                        </td>
                                        <td class="px-4 py-3 font-medium text-ink">
                                            {{ $result->product->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">
                                            {{ number_format($result->total_quantity, 0, ',', '.') }} pcs
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">
                                            {{ number_format($result->frequency, 0, ',', '.') }} nota
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">
                                            Rp {{ number_format($result->revenue, 0, ',', '.') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $result->label->badgeClasses() }}">
                                                {{ $result->label->displayName() }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <form method="POST" action="{{ route('clustering.results.validate', $result) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_valid" value="1">
                                                    <button
                                                        type="submit"
                                                        class="rounded-md border px-2.5 py-1 text-xs font-semibold transition {{ $result->is_valid === true ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-line-strong bg-surface text-ink-secondary hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-900' }}"
                                                    >
                                                        Sesuai
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('clustering.results.validate', $result) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="is_valid" value="0">
                                                    <button
                                                        type="submit"
                                                        class="rounded-md border px-2.5 py-1 text-xs font-semibold transition {{ $result->is_valid === false ? 'border-rose-700 bg-rose-700 text-white' : 'border-line-strong bg-surface text-ink-secondary hover:border-rose-300 hover:bg-rose-50 hover:text-rose-900' }}"
                                                    >
                                                        Tidak Sesuai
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
                        @foreach ($results as $result)
                            <div class="flex flex-col gap-2.5 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-mono text-xs text-ink-muted">{{ $result->product->code }}</p>
                                        <p class="font-semibold text-ink">{{ $result->product->name }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $result->label->badgeClasses() }}">
                                        {{ $result->label->displayName() }}
                                    </span>
                                </div>
                                <div class="grid grid-cols-3 gap-2 text-xs tabular-nums text-ink-secondary">
                                    <div>Terjual: <strong class="text-ink">{{ number_format($result->total_quantity, 0, ',', '.') }} pcs</strong></div>
                                    <div>Nota: <strong class="text-ink">{{ number_format($result->frequency, 0, ',', '.') }}</strong></div>
                                    <div class="text-right font-semibold text-ink">Rp {{ number_format($result->revenue, 0, ',', '.') }}</div>
                                </div>
                                <div class="flex items-center gap-2 pt-1">
                                    <form method="POST" action="{{ route('clustering.results.validate', $result) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_valid" value="1">
                                        <button
                                            type="submit"
                                            class="flex min-h-10 w-full items-center justify-center rounded-lg border px-3 text-xs font-semibold {{ $result->is_valid === true ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-line-strong bg-surface text-ink-secondary' }}"
                                        >
                                            Sesuai
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('clustering.results.validate', $result) }}" class="flex-1">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_valid" value="0">
                                        <button
                                            type="submit"
                                            class="flex min-h-10 w-full items-center justify-center rounded-lg border px-3 text-xs font-semibold {{ $result->is_valid === false ? 'border-rose-700 bg-rose-700 text-white' : 'border-line-strong bg-surface text-ink-secondary' }}"
                                        >
                                            Tidak Sesuai
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($results->hasPages())
                        <div class="border-t border-line px-4 py-3">
                            {{ $results->links() }}
                        </div>
                    @endif
                @endif
            </section>

            <section aria-labelledby="unsold-products-heading" class="rounded-xl border border-line bg-surface p-5 shadow-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="unsold-products-heading" class="text-base font-semibold text-ink">Barang Tidak Terjual</h2>
                        <p class="mt-0.5 text-xs text-ink-secondary">Belum ada penjualan pada periode ini. Periksa apakah masih perlu dijual.</p>
                    </div>
                    <span class="inline-flex rounded-full border border-line bg-surface-subtle px-2.5 py-0.5 text-xs font-semibold tabular-nums text-ink-secondary">
                        {{ number_format($unsoldCount, 0, ',', '.') }} barang
                    </span>
                </div>

                @if ($unsoldProducts->isEmpty())
                    <p class="mt-4 text-sm text-ink-secondary">Semua barang aktif memiliki catatan penjualan pada periode ini.</p>
                @else
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($unsoldProducts as $unsold)
                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface-subtle px-3 py-1.5 text-xs text-ink-secondary">
                                <span class="font-mono text-ink-muted">{{ $unsold->code }}</span>
                                <span class="font-medium text-ink">{{ $unsold->name }}</span>
                                <span class="rounded bg-canvas px-1.5 py-0.5 text-xs font-medium text-ink-muted">Tidak Terjual</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>

            <details class="group rounded-xl border border-line bg-surface shadow-card">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 text-sm font-semibold text-ink transition hover:bg-surface-subtle [&::-webkit-details-marker]:hidden">
                    <span>Detail perhitungan</span>
                    <span class="flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                        <span class="group-open:hidden">Tampilkan</span>
                        <span class="hidden group-open:inline">Sembunyikan</span>
                        <svg class="size-4 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </span>
                </summary>

                <div class="flex flex-col gap-6 border-t border-line p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line bg-surface-subtle px-4 py-3 text-xs text-ink-secondary">
                        <span>Metode: <strong class="font-semibold text-ink">K-Means (k = {{ $selectedRun->k }})</strong></span>
                        <span class="tabular-nums">Konvergen dalam <strong class="font-semibold text-ink">{{ $selectedRun->iterations }} iterasi</strong> · Praproses: log1p + Min-Max (0–1)</span>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-semibold text-ink">Grafik Sebaran &amp; Centroid</h3>
                                <p class="mt-0.5 text-xs text-ink-secondary">Sumbu X: Kuantitas ternormalisasi · Sumbu Y: Omzet ternormalisasi.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-ink-secondary">
                                <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-full bg-emerald-600"></span>Laris</span>
                                <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-full bg-amber-500"></span>Sedang</span>
                                <span class="inline-flex items-center gap-1"><span class="size-2.5 rounded-full bg-slate-500"></span>Kurang Laris</span>
                                <span class="inline-flex items-center gap-1"><span class="font-bold text-ink">&times;</span>Centroid</span>
                            </div>
                        </div>

                        <div class="mt-3 overflow-hidden rounded-lg border border-line bg-surface-subtle p-2">
                            <svg viewBox="0 0 420 250" class="h-56 w-full" role="img" aria-label="Grafik sebaran kelompok barang dan titik centroid">
                                <line x1="44" y1="20" x2="44" y2="210" stroke="#c4c9c3" stroke-width="1" />
                                <line x1="44" y1="210" x2="400" y2="210" stroke="#c4c9c3" stroke-width="1" />

                                @foreach ([0.25, 0.5, 0.75, 1.0] as $tick)
                                    @php
                                        $yPos = 210 - ($tick * 190);
                                        $xPos = 44 + ($tick * 356);
                                    @endphp
                                    <line x1="44" y1="{{ $yPos }}" x2="400" y2="{{ $yPos }}" stroke="#dde0dc" stroke-dasharray="3 3" stroke-width="1" />
                                    <line x1="{{ $xPos }}" y1="20" x2="{{ $xPos }}" y2="210" stroke="#dde0dc" stroke-dasharray="3 3" stroke-width="1" />
                                    <text x="38" y="{{ $yPos + 3 }}" text-anchor="end" font-size="9" fill="#555c56">{{ number_format($tick, 2) }}</text>
                                    <text x="{{ $xPos }}" y="224" text-anchor="middle" font-size="9" fill="#555c56">{{ number_format($tick, 2) }}</text>
                                @endforeach

                                <text x="38" y="213" text-anchor="end" font-size="9" fill="#555c56">0.00</text>
                                <text x="222" y="242" text-anchor="middle" font-size="10" fill="#3f4540">Kuantitas Ternormalisasi</text>
                                <text x="12" y="115" text-anchor="middle" font-size="10" fill="#3f4540" transform="rotate(-90 12 115)">Omzet Ternormalisasi</text>

                                @foreach ($scatterPoints as $point)
                                    @php
                                        $norm = $point->normalized_values;
                                        $cx = 44 + (((float) ($norm[0] ?? 0)) * 356);
                                        $cy = 210 - (((float) ($norm[2] ?? 0)) * 190);
                                        $fill = match ($point->label) {
                                            ClusterLabel::Fast => '#059669',
                                            ClusterLabel::Medium => '#d97706',
                                            ClusterLabel::Slow => '#64748b',
                                        };
                                    @endphp
                                    <circle cx="{{ number_format($cx, 2, '.', '') }}" cy="{{ number_format($cy, 2, '.', '') }}" r="4" fill="{{ $fill }}" fill-opacity="0.78">
                                        <title>{{ $point->product->code }} — {{ $point->product->name }} ({{ $point->label->displayName() }})</title>
                                    </circle>
                                @endforeach

                                @foreach ($selectedRun->centroids as $centroid)
                                    @php
                                        $coords = $centroid['coordinates'] ?? [0, 0, 0];
                                        $cx = 44 + (((float) $coords[0]) * 356);
                                        $cy = 210 - (((float) $coords[2]) * 190);
                                        $cLabel = ClusterLabel::tryFrom((string) ($centroid['label'] ?? ''));
                                    @endphp
                                    <g stroke="#181a18" stroke-width="2.2" stroke-linecap="round">
                                        <line x1="{{ number_format($cx - 5, 2, '.', '') }}" y1="{{ number_format($cy - 5, 2, '.', '') }}" x2="{{ number_format($cx + 5, 2, '.', '') }}" y2="{{ number_format($cy + 5, 2, '.', '') }}" />
                                        <line x1="{{ number_format($cx + 5, 2, '.', '') }}" y1="{{ number_format($cy - 5, 2, '.', '') }}" x2="{{ number_format($cx - 5, 2, '.', '') }}" y2="{{ number_format($cy + 5, 2, '.', '') }}" />
                                        <title>Centroid {{ $cLabel?->displayName() ?? '' }} (Rata-rata: {{ number_format((float) ($centroid['mean_score'] ?? 0), 4) }})</title>
                                    </g>
                                @endforeach
                            </svg>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-ink">Centroid Akhir (Ternormalisasi 0–1)</h3>
                        <div class="overflow-x-auto rounded-lg border border-line">
                            <table class="min-w-full divide-y divide-line text-xs sm:text-sm">
                                <thead class="bg-surface-subtle text-left text-xs font-semibold text-ink-secondary">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5">Kelompok</th>
                                        <th scope="col" class="px-4 py-2.5 text-right">Kuantitas</th>
                                        <th scope="col" class="px-4 py-2.5 text-right">Frekuensi</th>
                                        <th scope="col" class="px-4 py-2.5 text-right">Omzet</th>
                                        <th scope="col" class="px-4 py-2.5 text-right">Rata-rata</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-surface">
                                    @foreach ($selectedRun->centroids as $centroid)
                                        @php
                                            $centroidLabel = ClusterLabel::tryFrom((string) ($centroid['label'] ?? ''));
                                            $coords = $centroid['coordinates'] ?? [0, 0, 0];
                                        @endphp
                                        <tr>
                                            <td class="whitespace-nowrap px-4 py-2.5">
                                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $centroidLabel?->badgeClasses() ?? 'bg-surface-subtle text-ink-secondary border-line' }}">
                                                    {{ $centroidLabel?->displayName() ?? '-' }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-ink">{{ number_format((float) $coords[0], 4, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-ink">{{ number_format((float) $coords[1], 4, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-ink">{{ number_format((float) $coords[2], 4, ',', '.') }}</td>
                                            <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold tabular-nums text-ink">{{ number_format((float) ($centroid['mean_score'] ?? 0), 4, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($results !== null && $results->isNotEmpty())
                        <div>
                            <h3 class="mb-2 text-sm font-semibold text-ink">Nilai Ternormalisasi (Halaman Ini)</h3>
                            <div class="overflow-x-auto rounded-lg border border-line">
                                <table class="min-w-full divide-y divide-line text-xs">
                                    <thead class="bg-surface-subtle text-left font-semibold text-ink-secondary">
                                        <tr>
                                            <th scope="col" class="px-3.5 py-2.5">Kode</th>
                                            <th scope="col" class="px-3.5 py-2.5">Nama Barang</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-right">Kuantitas (0–1)</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-right">Frekuensi (0–1)</th>
                                            <th scope="col" class="px-3.5 py-2.5 text-right">Omzet (0–1)</th>
                                            <th scope="col" class="px-3.5 py-2.5">Kelompok</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line bg-surface">
                                        @foreach ($results as $result)
                                            @php
                                                $norm = $result->normalized_values;
                                            @endphp
                                            <tr>
                                                <td class="whitespace-nowrap px-3.5 py-2 font-mono text-ink-secondary">{{ $result->product->code }}</td>
                                                <td class="px-3.5 py-2 text-ink">{{ $result->product->name }}</td>
                                                <td class="whitespace-nowrap px-3.5 py-2 text-right tabular-nums text-ink">{{ number_format((float) ($norm[0] ?? 0), 4, ',', '.') }}</td>
                                                <td class="whitespace-nowrap px-3.5 py-2 text-right tabular-nums text-ink">{{ number_format((float) ($norm[1] ?? 0), 4, ',', '.') }}</td>
                                                <td class="whitespace-nowrap px-3.5 py-2 text-right tabular-nums text-ink">{{ number_format((float) ($norm[2] ?? 0), 4, ',', '.') }}</td>
                                                <td class="whitespace-nowrap px-3.5 py-2 text-ink-secondary">{{ $result->label->displayName() }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </details>
        @endif
    </div>
@endsection
