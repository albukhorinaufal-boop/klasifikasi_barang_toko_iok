@props([
    'id' => null,
    'name',
    'value' => '',
    'required' => false,
    'hasError' => false,
    'ariaLabel' => null,
    'compact' => false,
])

@php
    $inputId = $id ?? $name;
    $displayValue = \App\Support\DateInput::toDisplay($value);
    $isoValue = \App\Support\DateInput::toIso($displayValue) ?? '';
    $heightClass = $compact ? 'min-h-10 py-1.5' : 'min-h-11 py-2';
@endphp

<div data-date-field class="relative w-full">
    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="text"
        inputmode="numeric"
        maxlength="10"
        autocomplete="off"
        placeholder="dd/mm/yyyy"
        value="{{ $displayValue }}"
        data-date-text
        @if ($required) required @endif
        @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif
        {{ $attributes->merge([
            'class' => "block {$heightClass} w-full rounded-lg border ".($hasError ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface').' pl-3 pr-10 text-sm tabular-nums text-ink placeholder:text-ink-muted focus:border-brand-700',
        ]) }}
    >
    <input
        type="date"
        value="{{ $isoValue }}"
        data-date-native
        tabindex="-1"
        aria-hidden="true"
        class="pointer-events-none absolute inset-0 size-full opacity-0"
    >
    <button
        type="button"
        data-date-picker-trigger
        aria-label="Pilih tanggal dari kalender"
        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-lg text-ink-muted transition hover:text-ink"
    >
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
    </button>
</div>
