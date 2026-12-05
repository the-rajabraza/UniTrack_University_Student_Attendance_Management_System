{{--
    Inline dark callout banner for shortage warnings (<75%), locked 24h edit windows,
    or validation summaries.
    Props:
    - $variant (string): `info` | `success` | `warning` | `danger` (default: `info`).
    - $title (string|null): Optional bold callout title.
--}}
@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $styles = match ($variant) {
        'success' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-200',
        'warning' => 'bg-amber-500/10 border-amber-500/30 text-amber-200',
        'danger' => 'bg-rose-500/10 border-rose-500/35 text-rose-200',
        default => 'bg-brand-tint/60 border-brand-500/30 text-ink-secondary',
    };

    $iconName = match ($variant) {
        'success' => 'check',
        'warning', 'danger' => 'alert',
        default => 'shield',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-[var(--radius-control)] border px-4 py-3.5 text-sm leading-relaxed {$styles}"]) }} role="alert">
    <x-ui.icon :name="$iconName" class="w-5 h-5 shrink-0 mt-0.5" />
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold text-ink-primary mb-0.5">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>
</div>
