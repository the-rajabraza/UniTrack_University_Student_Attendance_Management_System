{{--
    Dark cozy styled `<select>` control with crisp custom chevron and accessible focus ring.
    Props:
    - $name (string): Field name & default ID.
    - $id (string|null): Optional custom ID.
    - $label (string|null): Optional field label.
    - $required (bool): Required flag.
    - $optionalTag (string|null): Optional inline label hint.
    - $hint (string|null): Helper caption beneath select.
    Slots:
    - $slot: `<option>` items.
--}}
@props([
    'name',
    'id' => null,
    'label' => null,
    'required' => false,
    'optionalTag' => null,
    'hint' => null,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-rose-500/70 focus:border-rose-400 focus:ring-rose-500/30' : 'border-border-strong focus:border-border-accent focus:ring-brand-500/30';
@endphp

<div>
    @if ($label)
        <x-form.label :for="$inputId" :value="$label" :required="$required" :optionalTag="$optionalTag" />
    @endif

    <div class="relative">
        <select
            id="{{ $inputId }}"
            name="{{ $name }}"
            @required($required)
            {{ $attributes->merge(['class' => "w-full min-h-[44px] appearance-none rounded-[var(--radius-control)] bg-surface-input border pl-3.5 pr-10 py-2.5 text-sm text-ink-primary focus:outline-none focus:ring-2 transition {$borderClass}"]) }}
        >
            {{ $slot }}
        </select>

        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-ink-muted" aria-hidden="true">
            <x-ui.icon name="chevron-down" />
        </span>
    </div>

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-muted">{{ $hint }}</p>
    @endif

    <x-form.error :name="$name" />
</div>
