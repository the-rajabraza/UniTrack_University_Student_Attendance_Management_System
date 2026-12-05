{{--
    Dark cozy text/email/password input with optional `personName` strict character guard.
    Props:
    - $name (string): Input name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $type (string): HTML input type (`text` | `email` | `password`, default: `text`).
    - $mode (string|null): Optional Alpine strict guard (`personName` blocks digits & script chars).
    - $value (string|null): Initial value (defaults to `old($name)`).
    - $required (bool): Required flag.
    - $optionalTag (string|null): Optional inline label hint (e.g. `(Optional)`).
    - $hint (string|null): Subtle helper caption beneath the input.
    - $bag (string): Error bag name (default: `default`).
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'mode' => null,
    'value' => null,
    'required' => false,
    'optionalTag' => null,
    'hint' => null,
    'bag' => 'default',
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = $type === 'password' ? '' : (string) old($name, $value ?? '');
    $hasError = $errors->getBag($bag)->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div @if ($mode) x-data="strictInput(@js($mode), @js($resolvedValue))" @endif>
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" :optionalTag="$optionalTag" />
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($mode)
            x-model="value"
            @keydown="handleKeydown($event)"
            @input="format($event)"
        @elseif ($type !== 'password')
            value="{{ $resolvedValue }}"
        @endif
        @required($required)
        {{ $attributes->merge(['class' => "w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
    />

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted leading-relaxed">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" :bag="$bag" />
</div>
