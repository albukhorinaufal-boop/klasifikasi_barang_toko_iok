@props([
    'title',
    'description' => null,
    'icon' => 'catalog',
    'tone' => 'neutral',
])

@php
    $iconPaths = [
        'catalog' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z',
        'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'search' => 'M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z',
        'inbox' => 'M12 4v12m0 0l-4-4m4 4l4-4M4 18h16',
        'receipt' => 'M9 14l2 2 4-4m-9 8h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'stock' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'upload' => 'M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 12V4m0 0l-4 4m4-4l4 4',
        'cluster' => 'M7 12a3 3 0 100-6 3 3 0 000 6zm10 6a3 3 0 100-6 3 3 0 000 6zm0-12a2 2 0 100-4 2 2 0 000 4zM7 20a2 2 0 100-4 2 2 0 000 4z',
        'report' => 'M9 17v-6m4 6V7m4 10v-3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    ];

    $path = $iconPaths[$icon] ?? $iconPaths['catalog'];
    $isPositive = $tone === 'positive';
    $wrapperClasses = $isPositive
        ? 'border-emerald-200 bg-emerald-50/60'
        : 'border-line bg-surface-subtle';
    $iconWrapperClasses = $isPositive
        ? 'border-emerald-200 bg-surface text-brand-700'
        : 'border-line bg-surface text-ink-secondary';
@endphp

<div {{ $attributes->merge(['class' => "flex flex-col items-center justify-center rounded-xl border {$wrapperClasses} px-5 py-8 text-center sm:px-6"]) }}>
    <div class="mb-3 flex size-10 items-center justify-center rounded-full border {{ $iconWrapperClasses }}">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
        </svg>
    </div>
    <h3 class="text-sm font-semibold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-ink-secondary">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
