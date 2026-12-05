{{--
    Auto-uppercase academic code & Student ID input.
    Modes:
    - `code` (default): Uppercase `A-Z`, `0-9`, `-` (`SEN-304`, `FAC-1001`, `FALL-2026`).
    - `alphaCode`: Uppercase `A-Z`, `0-9` only (`CSC`, `SEN`).
    - `studentId`: Strict `CSC-24S-050` auto-dash mask (3 capital letters -> auto `-` -> 3-char batch -> auto `-` -> 3 digits).
    Props:
    - $name (string): Input name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $mode (string): `code` | `alphaCode` | `studentId` (default: `code`).
    - $value (string|null): Initial code value.
    - $maxlength (int|null): Character cap (automatically `11` when `mode === 'studentId'`).
    - $required (bool): Required flag.
    - $hint (string|null): Helper format text.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'mode' => 'code',
    'value' => null,
    'maxlength' => null,
    'required' => false,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = (string) old($name, $value ?? '');
    $resolvedMaxLength = $maxlength ?? ($mode === 'studentId' ? 11 : 32);
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div x-data="strictInput(@js($mode), @js($resolvedValue))">
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" />
    @endif

    <input
        id="{{ $inputId }}"
        name="{{ $name }}"
        type="text"
        x-model="value"
        @keydown="handleKeydown($event)"
        @input="format($event)"
        maxlength="{{ $resolvedMaxLength }}"
        @required($required)
        {{ $attributes->merge(['class' => "w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border px-3.5 py-2.5 text-sm font-mono uppercase tracking-wider text-ink-primary placeholder:text-ink-muted/60 focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
    />

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
