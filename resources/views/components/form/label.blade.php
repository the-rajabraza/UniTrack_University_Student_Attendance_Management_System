{{--
    Accessible dark form field label with required indicator and optional helper tag.
    Props:
    - $for (string|null): Input element ID.
    - $value (string|null): Label text (falls back to slot).
    - $required (bool): Renders rose `*` indicator when true.
    - $optionalTag (string|null): Subtle inline badge/note (e.g. `(Optional)`).
--}}
@props([
    'for' => null,
    'value' => null,
    'required' => false,
    'optionalTag' => null,
])

<label
    @if ($for) for="{{ $for }}" @endif
    {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink-secondary mb-1.5']) }}
>
    <span>{{ $value ?? $slot }}</span>
    @if ($required)
        <span class="text-rose-400 ml-0.5" aria-hidden="true">*</span>
    @elseif ($optionalTag)
        <span class="text-xs font-normal text-ink-muted ml-1">{{ $optionalTag }}</span>
    @endif
</label>
