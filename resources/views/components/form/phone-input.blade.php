{{--
    Strict phone input allowing only digits `0-9` and a single optional leading `+` (max 16 chars).
    Props:
    - $name (string): Input name & default ID (default: `phone`).
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $value (string|null): Initial phone string.
    - $required (bool): Required flag.
    - $optionalTag (string|null): Optional inline label badge (e.g. `(Optional)`).
    - $hint (string|null): Optional format guidance.
--}}
@props([
    'name' => 'phone',
    'id' => null,
    'label' => null,
    'value' => null,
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

<div x-data="strictInput('phone', @js($resolvedValue))">
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" :optionalTag="$optionalTag" />
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="tel"
        inputmode="tel"
        x-model="value"
        @keydown="handleKeydown($event)"
        @input="format($event)"
        maxlength="16"
        autocomplete="tel"
        @required($required)
        {{ $attributes->merge(['placeholder' => '+923001234567', 'class' => "w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm font-mono text-ink-primary placeholder:text-ink-muted/60 focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
    />

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
