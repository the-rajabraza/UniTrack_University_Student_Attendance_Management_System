{{--
    Accessible touch-friendly button or anchor styled for UniTrack's dark academic palette.
    Props:
    - $variant (string): `primary` | `secondary` | `danger` | `ghost` (default: `primary`).
    - $size (string): `sm` | `md` | `lg` (default: `md`, touch-safe `min-h-[44px]`).
    - $href (string|null): Renders an `<a>` link when provided; otherwise `<button>`.
    - $type (string): HTML button type (`button` | `submit` | `reset`, default: `button`).
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border border-border-strong bg-surface-elevated hover:bg-surface text-ink-primary',
        'danger' => 'bg-rose-600 hover:bg-rose-500 active:bg-rose-700 text-white shadow-sm',
        'ghost' => 'text-ink-secondary hover:bg-surface-elevated hover:text-ink-primary',
        default => 'bg-brand-600 hover:bg-brand-500 active:bg-brand-700 text-white shadow-sm',
    };

    $sizeClasses = match ($size) {
        'sm' => 'min-h-[38px] px-3 py-1.5 text-xs',
        'lg' => 'min-h-[48px] px-6 py-3 text-base',
        default => 'min-h-[44px] px-4 py-2.5 text-sm',
    };

    $baseClasses = "inline-flex items-center justify-center gap-2 rounded-[var(--radius-control)] font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer {$variantClasses} {$sizeClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </button>
@endif
