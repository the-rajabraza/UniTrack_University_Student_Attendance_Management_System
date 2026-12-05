{{--
    Cozy elevated dark surface card wrapped in a Tailwind v4 container query (`@container`).
    Props:
    - $title (string|null): Optional card heading.
    - $subtitle (string|null): Optional descriptive caption beneath the title.
    - $padding (string): Inner body padding classes (default: `p-5 sm:p-6`).
    Slots:
    - $actions: Optional right-aligned header controls or badges.
    - $slot: Main card body.
    - $footer: Optional recessed footer bar.
--}}
@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-5 sm:p-6',
])

<section {{ $attributes->merge(['class' => '@container bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-col @md:flex-row @md:items-center @md:justify-between gap-3 px-5 py-4 sm:px-6 border-b border-border-subtle">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold tracking-tight text-ink-primary truncate">
                        {{ $title }}
                    </h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-ink-muted leading-relaxed">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>

            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3.5 sm:px-6 bg-surface/50 border-t border-border-subtle">
            {{ $footer }}
        </div>
    @endisset
</section>
