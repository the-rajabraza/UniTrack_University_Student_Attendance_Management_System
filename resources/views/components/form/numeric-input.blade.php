{{--
    Strict digits-only whole-number input (`credit_hours`, `capacity`, `per_page`, etc.).
    Blocks letters, `e`, `E`, `+`, `-`, `.`, and symbols live on keydown AND paste.
    Props:
    - $name (string): Input name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $value (int|string|null): Initial numeric value.
    - $min (int|null): Advisory minimum whole number.
    - $max (int|null): Advisory maximum whole number.
    - $maxlength (int): Max digit count (default: 6).
    - $required (bool): Required flag.
    - $hint (string|null): Optional format guidance (e.g. `Digits only (1–6)`).
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'min' => null,
    'max' => null,
    'maxlength' => 6,
    'required' => false,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = (string) old($name, $value ?? '');
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div x-data="strictInput('integer', @js($resolvedValue))">
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" />
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="text"
        inputmode="numeric"
        pattern="[0-9]*"
        x-model="value"
        @keydown="handleKeydown($event)"
        @input="format($event)"
        maxlength="{{ $maxlength }}"
        @if ($min !== null) data-min="{{ $min }}" @endif
        @if ($max !== null) data-max="{{ $max }}" @endif
        @required($required)
        {{ $attributes->merge(['class' => "w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm font-mono tabular-nums text-ink-primary placeholder:text-ink-muted/70 focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
    />

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
