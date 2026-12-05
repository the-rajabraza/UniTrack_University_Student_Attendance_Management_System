{{--
    Accessible inline rose validation error message with alert icon.
    Props:
    - $name (string): Validation field key.
    - $bag (string): Laravel ErrorBag name (default: `default`).
--}}
@props([
    'name',
    'bag' => 'default',
])

@php
    $errorBag = $errors->getBag($bag);
@endphp

@if ($errorBag->has($name))
    <p {{ $attributes->merge(['class' => 'mt-1.5 flex items-start gap-1.5 text-xs font-medium text-rose-300']) }} role="alert">
        <x-ui.icon name="alert" class="w-3.5 h-3.5 shrink-0 mt-0.5 text-rose-400" />
        <span>{{ $errorBag->first($name) }}</span>
    </p>
@endif
