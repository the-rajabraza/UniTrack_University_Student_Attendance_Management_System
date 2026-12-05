{{-- UniTrack Dark Cozy Academic Tailwind Pagination View (Mobile + Desktop Responsive) --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-4">
        {{-- Compact Mobile Controls (< sm) --}}
        <div class="flex flex-1 justify-between sm:hidden gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[40px] items-center rounded-[var(--radius-control)] border border-border-subtle bg-surface px-3.5 py-2 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                    &larr; Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex min-h-[40px] items-center rounded-[var(--radius-control)] border border-border-strong bg-surface-elevated hover:bg-surface px-3.5 py-2 text-xs font-medium text-ink-primary transition">
                    &larr; Previous
                </a>
            @endif

            <span class="inline-flex items-center text-xs font-mono text-ink-muted tabular-nums">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex min-h-[40px] items-center rounded-[var(--radius-control)] border border-border-strong bg-surface-elevated hover:bg-surface px-3.5 py-2 text-xs font-medium text-ink-primary transition">
                    Next &rarr;
                </a>
            @else
                <span class="inline-flex min-h-[40px] items-center rounded-[var(--radius-control)] border border-border-subtle bg-surface px-3.5 py-2 text-xs font-medium text-ink-muted/50 cursor-not-allowed">
                    Next &rarr;
                </span>
            @endif
        </div>

        {{-- Full Desktop Pagination (sm+) --}}
        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-ink-muted tabular-nums">
                Showing
                @if ($paginator->firstItem())
                    <span class="font-semibold text-ink-primary">{{ $paginator->firstItem() }}</span>
                    to
                    <span class="font-semibold text-ink-primary">{{ $paginator->lastItem() }}</span>
                @else
                    {{ $paginator->count() }}
                @endif
                of
                <span class="font-semibold text-ink-primary">{{ $paginator->total() }}</span>
                results
            </p>

            <div class="inline-flex items-center gap-1" aria-label="Pagination pages">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-subtle bg-surface text-ink-muted/40 cursor-not-allowed">
                        &lsaquo;
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-strong bg-surface-elevated hover:bg-brand-tint hover:text-brand-400 text-ink-secondary transition">
                        &lsaquo;
                    </a>
                @endif

                {{-- Page Numbers --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex h-9 min-w-[36px] items-center justify-center px-2 text-xs text-ink-muted">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" class="inline-flex h-9 min-w-[36px] items-center justify-center rounded-lg bg-brand-600 px-3 text-xs font-semibold text-white tabular-nums shadow-sm">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="inline-flex h-9 min-w-[36px] items-center justify-center rounded-lg border border-border-subtle bg-surface-card hover:bg-surface-elevated hover:text-ink-primary px-3 text-xs font-medium text-ink-secondary tabular-nums transition">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-strong bg-surface-elevated hover:bg-brand-tint hover:text-brand-400 text-ink-secondary transition">
                        &rsaquo;
                    </a>
                @else
                    <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-border-subtle bg-surface text-ink-muted/40 cursor-not-allowed">
                        &rsaquo;
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
