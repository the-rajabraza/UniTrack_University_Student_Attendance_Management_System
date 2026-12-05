{{--
    Attendance percentage bar featuring UniTrack's 75% threshold tick marker and
    automatic semantic coloring: Emerald (>=80%), Amber (75–79.99%), Rose (<75%).
    Props:
    - $percentage (float|int|null): Computed attendance percentage (null = 0 sessions conducted yet).
    - $threshold (float|null): Shortage threshold percentage (defaults to `config('unitrack.shortage_threshold', 75.0)`).
    - $showLabel (bool): Show right-aligned `tabular-nums` percentage readout (default: true).
--}}
@props([
    'percentage' => null,
    'threshold' => null,
    'showLabel' => true,
])

@php
    $resolvedThreshold = (float) ($threshold ?? config('unitrack.shortage_threshold', 75.0));
    $hasData = $percentage !== null;
    $clamped = $hasData ? max(0.0, min(100.0, (float) $percentage)) : 0.0;

    $barColor = match (true) {
        ! $hasData => 'bg-slate-600',
        $clamped < $resolvedThreshold => 'bg-rose-500',
        $clamped < ($resolvedThreshold + 5.0) => 'bg-amber-500',
        default => 'bg-emerald-500',
    };

    $textColor = match (true) {
        ! $hasData => 'text-ink-muted',
        $clamped < $resolvedThreshold => 'text-rose-300',
        $clamped < ($resolvedThreshold + 5.0) => 'text-amber-300',
        default => 'text-emerald-300',
    };
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($showLabel)
        <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
            <span class="text-ink-muted">
                @if (! $hasData)
                    No sessions marked yet
                @elseif ($clamped < $resolvedThreshold)
                    Below {{ number_format($resolvedThreshold, 0) }}% threshold
                @else
                    Standing OK
                @endif
            </span>
            <span class="font-mono font-semibold tabular-nums {{ $textColor }}">
                {{ $hasData ? number_format($clamped, 2) . '%' : '—' }}
            </span>
        </div>
    @endif

    <div
        class="relative h-2.5 w-full rounded-full bg-surface-input border border-border-subtle overflow-hidden"
        role="progressbar"
        aria-valuenow="{{ $hasData ? round($clamped, 2) : 0 }}"
        aria-valuemin="0"
        aria-valuemax="100"
    >
        <div
            class="h-full rounded-full transition-all duration-300 {{ $barColor }}"
            style="width: {{ $clamped }}%;"
        ></div>

        {{-- Subtle vertical threshold tick marker at 75% --}}
        <span
            class="pointer-events-none absolute inset-y-0 w-0.5 bg-ink-primary/60"
            style="left: {{ max(0.0, min(100.0, $resolvedThreshold)) }}%;"
            title="{{ number_format($resolvedThreshold, 0) }}% minimum attendance threshold"
            aria-hidden="true"
        ></span>
    </div>
</div>
