{{--
    KPI metric tile for Admin, Teacher, and Student dashboards (`tabular-nums`).
    Props:
    - $label (string): Uppercase metric label.
    - $value (string|int|float): Primary KPI readout.
    - $subtext (string|null): Optional helper or trend note.
    - $accent (string): Semantic left-edge / icon tint (`brand`, `emerald`, `rose`, `amber`, `sky`).
    - $icon (string|null): Optional `x-ui.icon` name.
--}}
@props([
    'label',
    'value',
    'subtext' => null,
    'accent' => 'brand',
    'icon' => null,
])

@php
    $accentClasses = match ($accent) {
        'emerald' => ['bar' => 'bg-emerald-500', 'iconBg' => 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30'],
        'rose' => ['bar' => 'bg-rose-500', 'iconBg' => 'bg-rose-500/15 text-rose-300 ring-rose-500/30'],
        'amber' => ['bar' => 'bg-amber-500', 'iconBg' => 'bg-amber-500/15 text-amber-300 ring-amber-500/30'],
        'sky' => ['bar' => 'bg-sky-500', 'iconBg' => 'bg-sky-500/15 text-sky-300 ring-sky-500/30'],
        default => ['bar' => 'bg-brand-500', 'iconBg' => 'bg-brand-tint text-brand-400 ring-brand-500/30'],
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-5']) }}>
    <span class="absolute inset-y-0 left-0 w-1 {{ $accentClasses['bar'] }}" aria-hidden="true"></span>

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted truncate">{{ $label }}</p>
            <p class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-ink-primary tabular-nums" style="font-family: var(--font-display);">
                {{ $value }}
            </p>
            @if ($subtext)
                <p class="mt-1.5 text-xs text-ink-muted leading-snug">{{ $subtext }}</p>
            @endif
        </div>

        @if ($icon)
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 {{ $accentClasses['iconBg'] }}">
                <x-ui.icon :name="$icon" class="w-5 h-5" />
            </div>
        @endif
    </div>
</div>
