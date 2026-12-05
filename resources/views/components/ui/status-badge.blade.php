{{--
    Semantic status pill supporting any UniTrack Backed Enum (with `label()` & `badgeClasses()`)
    or explicit `variant` + `label` overrides (including `shortage` warning pills).
    Props:
    - $enum (object|null): Any UniTrack enum (`AttendanceStatus`, `LeaveRequestStatus`, `UserRole`, etc.).
    - $variant (string): `brand` | `emerald` | `rose` | `amber` | `sky` | `slate` | `shortage`.
    - $label (string|null): Optional text override (falls back to enum label or slot).
--}}
@props([
    'enum' => null,
    'variant' => 'slate',
    'label' => null,
])

@php
    $classes = ($enum !== null && method_exists($enum, 'badgeClasses'))
        ? $enum->badgeClasses()
        : match ($variant) {
            'brand' => 'bg-brand-tint text-brand-400 ring-1 ring-brand-500/30',
            'emerald' => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30',
            'rose', 'shortage' => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30',
            'amber' => 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30',
            'sky' => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30',
            default => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/30',
        };

    $text = $label ?? (($enum !== null && method_exists($enum, 'label')) ? $enum->label() : null);
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap {$classes}"]) }}>
    {{ $text ?? $slot }}
</span>
