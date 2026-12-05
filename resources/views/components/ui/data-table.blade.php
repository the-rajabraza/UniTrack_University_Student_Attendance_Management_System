{{--
    Responsive data display container: renders a stacked card view below `md` (`mobile` slot)
    and a full-width dark table at `md+` (`head` & `slot` table rows) with optional dark pagination.
    Props:
    - $paginator (object|null): Optional Laravel paginator (`links()` rendered cleanly in footer).
    Slots:
    - $head: Table `<tr>` header cells (`<th>`).
    - $slot: Desktop table `<tbody>` rows (`<tr>`).
    - $mobile: Optional stacked mobile cards rendered below `md` (prevents horizontal phone overflow).
--}}
@props([
    'paginator' => null,
])

<div {{ $attributes->merge(['class' => 'bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] overflow-hidden']) }}>
    @isset($mobile)
        {{-- Mobile Stacked Cards (< md) --}}
        <div class="md:hidden divide-y divide-border-subtle">
            {{ $mobile }}
        </div>
    @endisset

    {{-- Desktop Crisp Table (md+ when mobile slot exists, or always with horizontal overflow guard) --}}
    <div class="{{ isset($mobile) ? 'hidden md:block' : 'block' }} overflow-x-auto">
        <table class="min-w-full divide-y divide-border-subtle text-left text-sm">
            @isset($head)
                <thead class="bg-surface/80 text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    {{ $head }}
                </thead>
            @endisset
            <tbody class="divide-y divide-border-subtle text-ink-secondary">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages())
        <div class="px-4 py-3.5 sm:px-6 bg-surface/50 border-t border-border-subtle">
            {{ $paginator->links() }}
        </div>
    @endif
</div>
