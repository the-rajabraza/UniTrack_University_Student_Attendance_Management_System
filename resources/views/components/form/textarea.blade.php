{{--
    Dark cozy multi-line textarea with live Alpine character counter (`0 / max`).
    Props:
    - $name (string): Input name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $value (string|null): Initial plain text content.
    - $rows (int): Visible textarea rows (default: 4).
    - $maxlength (int): Maximum permitted characters (default: 1000).
    - $required (bool): Required flag.
    - $optionalTag (string|null): Optional inline label hint.
    - $hint (string|null): Helper guidance caption.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 4,
    'maxlength' => 1000,
    'required' => false,
    'optionalTag' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = (string) old($name, $value ?? '');
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div x-data="charCounter(@js($resolvedValue), {{ (int) $maxlength }})">
    <div class="flex items-center justify-between gap-2">
        @if ($label)
            <x-form.label :for="$inputId" :value="$label" :required="$required" :optionalTag="$optionalTag" />
        @else
            <span></span>
        @endif

        <span
            class="text-[11px] font-mono tabular-nums mb-1.5"
            :class="nearLimit ? 'text-amber-300' : 'text-ink-muted'"
            aria-live="polite"
        >
            <span x-text="count"></span> / {{ (int) $maxlength }}
        </span>
    </div>

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ (int) $rows }}"
        maxlength="{{ (int) $maxlength }}"
        x-model="content"
        @required($required)
        {{ $attributes->merge(['class' => "w-full rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:outline-none focus:ring-2 transition resize-y {$borderClass}"]) }}
    ></textarea>

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
