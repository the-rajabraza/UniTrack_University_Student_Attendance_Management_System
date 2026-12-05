{{--
    Dark native ISO date picker (`YYYY-MM-DD`) supporting static or Alpine dynamic `min`/`max` bounds.
    Props:
    - $name (string): Input name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $value (string|null): Initial ISO date value.
    - $min (string|null): Minimum allowed date (`YYYY-MM-DD`).
    - $max (string|null): Maximum allowed date (`YYYY-MM-DD`).
    - $required (bool): Required flag.
    - $hint (string|null): Optional helper text.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'min' => null,
    'max' => null,
    'required' => false,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = (string) old($name, $value ?? '');
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div>
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" />
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="date"
        value="{{ $resolvedValue }}"
        @if ($min) min="{{ $min }}" @endif
        @if ($max) max="{{ $max }}" @endif
        @required($required)
        {{ $attributes->merge(['class' => "w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm font-mono text-ink-primary focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
    />

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
