{{--
    Role-driven sidebar navigation rail partial (shared between Desktop Sidebar & Mobile Slide-Over Drawer).
    Variables hydrated by AppShellComposer: $navGroups, $shellUser, $shellRole.
    Optional local variable: $isMobile (bool, default false).
--}}
@php
    $isMobile = $isMobile ?? false;
@endphp

<div class="flex h-full flex-col">
    {{-- Brand Header --}}
    <div class="flex h-16 shrink-0 items-center justify-between px-4 border-b border-border-subtle">
        <a
            href="{{ route('dashboard') }}"
            class="flex items-center gap-2.5 min-w-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 rounded-lg"
        >
            <x-application-logo class="w-9 h-9 shrink-0" />
            <div class="min-w-0" @if (! $isMobile) x-show="!sidebarCollapsed" x-transition.opacity @endif>
                <span class="block text-base font-bold tracking-tight text-ink-primary truncate" style="font-family: var(--font-display);">
                    UniTrack
                </span>
                <span class="block text-[11px] font-medium text-brand-400 truncate">
                    {{ $shellRole?->label() ?? 'Portal' }}
                </span>
            </div>
        </a>

        @if ($isMobile)
            <button
                type="button"
                @click="closeMobileDrawer()"
                aria-label="Close navigation menu"
                class="inline-flex h-10 w-10 items-center justify-center rounded-[var(--radius-control)] text-ink-muted hover:bg-surface-elevated hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 cursor-pointer"
            >
                <x-ui.icon name="x" />
            </button>
        @endif
    </div>

    {{-- Grouped Role Navigation Links --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Primary portal navigation">
        @foreach ($navGroups as $group)
            <div>
                <p
                    class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-ink-muted/80"
                    @if (! $isMobile) x-show="!sidebarCollapsed" @endif
                >
                    {{ $group['heading'] }}
                </p>

                <ul class="space-y-1">
                    @foreach ($group['items'] as $item)
                        <li>
                            @if ($item['available'])
                                <a
                                    href="{{ $item['href'] }}"
                                    @if ($isMobile) @click="closeMobileDrawer()" @endif
                                    title="{{ $item['label'] }}"
                                    class="group flex items-center gap-3 min-h-[42px] rounded-[var(--radius-control)] px-3 py-2 text-sm font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 {{ $item['active'] ? 'bg-brand-tint text-brand-400 border-l-2 border-brand-500 pl-2.5' : 'text-ink-secondary hover:bg-surface-elevated/80 hover:text-ink-primary' }}"
                                    @if ($item['active']) aria-current="page" @endif
                                >
                                    <x-ui.icon :name="$item['icon']" class="{{ $item['active'] ? 'text-brand-400' : 'text-ink-muted group-hover:text-ink-primary' }}" />
                                    <span class="truncate" @if (! $isMobile) x-show="!sidebarCollapsed" @endif>
                                        {{ $item['label'] }}
                                    </span>
                                </a>
                            @else
                                <span
                                    title="{{ $item['label'] }} (Available in upcoming phase)"
                                    class="flex items-center justify-between gap-2 min-h-[42px] rounded-[var(--radius-control)] px-3 py-2 text-sm font-medium text-ink-muted/55 cursor-not-allowed select-none"
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <x-ui.icon :name="$item['icon']" class="text-ink-muted/45" />
                                        <span class="truncate" @if (! $isMobile) x-show="!sidebarCollapsed" @endif>
                                            {{ $item['label'] }}
                                        </span>
                                    </span>
                                    <span
                                        class="shrink-0 rounded-full bg-surface-elevated/80 px-1.5 py-0.5 text-[10px] font-medium text-ink-muted/70"
                                        @if (! $isMobile) x-show="!sidebarCollapsed" @endif
                                    >
                                        Soon
                                    </span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- User Identity & Sign-Out Footer --}}
    @if ($shellUser)
        <div class="shrink-0 border-t border-border-subtle p-3">
            <div class="flex items-center gap-3 rounded-[var(--radius-control)] bg-surface-card/70 border border-border-subtle p-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-tint text-xs font-bold text-brand-400 ring-1 ring-brand-500/30 uppercase">
                    {{ mb_substr($shellUser->name, 0, 2) }}
                </div>

                <div class="min-w-0 flex-1" @if (! $isMobile) x-show="!sidebarCollapsed" @endif>
                    <p class="truncate text-xs font-semibold text-ink-primary">{{ $shellUser->name }}</p>
                    <p class="truncate text-[11px] font-mono text-ink-muted">{{ $shellUser->primaryIdentifier() }}</p>
                </div>

                <form method="POST" action="{{ route('logout') }}" @if (! $isMobile) x-show="!sidebarCollapsed" @endif>
                    @csrf
                    <button
                        type="submit"
                        title="Sign out"
                        aria-label="Sign out"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-rose-500/15 hover:text-rose-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 transition cursor-pointer"
                    >
                        <x-ui.icon name="logout" class="w-4 h-4" />
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
