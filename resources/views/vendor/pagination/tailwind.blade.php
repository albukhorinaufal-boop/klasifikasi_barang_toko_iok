@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-10 cursor-not-allowed items-center rounded-lg border border-line bg-canvas px-3.5 py-2 text-xs font-semibold text-ink-muted">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex min-h-10 items-center rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink">
                    Sebelumnya
                </a>
            @endif

            <span class="text-xs font-medium tabular-nums text-ink-secondary">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex min-h-10 items-center rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-xs font-semibold text-ink-secondary hover:bg-canvas hover:text-ink">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex min-h-10 cursor-not-allowed items-center rounded-lg border border-line bg-canvas px-3.5 py-2 text-xs font-semibold text-ink-muted">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
            <p class="text-xs text-ink-secondary tabular-nums">
                Menampilkan
                <span class="font-semibold text-ink">{{ number_format($paginator->firstItem() ?? 0, 0, ',', '.') }}</span>
                sampai
                <span class="font-semibold text-ink">{{ number_format($paginator->lastItem() ?? 0, 0, ',', '.') }}</span>
                dari
                <span class="font-semibold text-ink">{{ number_format($paginator->total(), 0, ',', '.') }}</span>
                data
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex min-h-9 cursor-not-allowed items-center rounded-lg border border-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-muted">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink">
                        Sebelumnya
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex min-h-9 items-center px-2 text-xs text-ink-muted">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-emerald-200 bg-brand-50 px-2.5 text-xs font-bold tabular-nums text-brand-800">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium tabular-nums text-ink-secondary transition hover:bg-canvas hover:text-ink">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex min-h-9 items-center rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-secondary transition hover:bg-canvas hover:text-ink">
                        Berikutnya
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex min-h-9 cursor-not-allowed items-center rounded-lg border border-line bg-canvas px-3 py-1.5 text-xs font-semibold text-ink-muted">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
