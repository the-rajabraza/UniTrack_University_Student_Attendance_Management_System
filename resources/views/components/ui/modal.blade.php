{{--
    Accessible dark modal dialog driven by Alpine.js custom window events (`open-modal` / `close-modal`).
    Props:
    - $name (string): Unique modal identifier dispatched via `$dispatch('open-modal', 'name')`.
    - $title (string|null): Optional dialog heading.
    - $maxWidth (string): Tailwind max-width class (`max-w-md` | `max-w-lg` | `max-w-2xl`, default: `max-w-lg`).
    Slots:
    - $slot: Modal body content.
    - $footer: Optional footer action bar.
--}}
@props([
    'name',
    'title' => null,
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
    x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    @if ($title) aria-label="{{ $title }}" @endif
>
    {{-- Backdrop Scrim --}}
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-canvas/80 backdrop-blur-sm"
        aria-hidden="true"
    ></div>

    {{-- Dialog Surface --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="relative z-10 w-full {{ $maxWidth }} rounded-[var(--radius-card)] bg-surface-card border border-border-strong shadow-[var(--shadow-modal)] overflow-hidden"
    >
        @if ($title)
            <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-border-subtle">
                <h3 class="text-base font-semibold text-ink-primary">{{ $title }}</h3>
                <button
                    type="button"
                    @click="open = false"
                    aria-label="Close modal"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-elevated hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 cursor-pointer"
                >
                    <x-ui.icon name="x" class="w-4 h-4" />
                </button>
            </div>
        @endif

        <div class="p-5 sm:p-6">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex flex-wrap items-center justify-end gap-2.5 px-5 py-3.5 bg-surface/60 border-t border-border-subtle">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
