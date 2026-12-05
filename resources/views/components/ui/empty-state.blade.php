{{--
    Friendly dark academic empty state for tables, rosters, and search results.
    Props:
    - $title (string): Concise empty state headline.
    - $description (string|null): Supportive next-step explanation.
    - $icon (string): Icon name passed to `<x-ui.icon>` (default: `layers`).
    Slots:
    - $slot: Optional CTA button(s).
--}}
@props([
    'title',
    'description' => null,
    'icon' => 'layers',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center text-center py-12 px-4']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-tint/80 text-brand-400 ring-1 ring-brand-500/30 mb-4">
        <x-ui.icon :name="$icon" class="w-6 h-6" />
    </div>
    <h3 class="text-base font-semibold text-ink-primary">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 text-sm text-ink-muted max-w-md leading-relaxed">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
            {{ $slot }}
        </div>
    @endif
</div>
