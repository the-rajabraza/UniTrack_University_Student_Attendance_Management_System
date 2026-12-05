{{--
    Sticky top utility bar with mobile drawer toggle, desktop rail toggle,
    breadcrumbs, active semester badge, role pill, and profile dropdown.
    Intentionally excludes any in-app notification bell per UniTrack's Email-Only policy.
--}}
<header class="sticky top-0 z-30 h-16 shrink-0 bg-surface/90 backdrop-blur-md border-b border-border-subtle">
    <div class="flex h-full items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
        {{-- Left: Navigation Controls + Breadcrumbs --}}
        <div class="flex items-center gap-3 min-w-0">
            {{-- Mobile Hamburger Trigger (< lg) --}}
            <button
                type="button"
                @click="sidebarOpen = true"
                :aria-expanded="sidebarOpen.toString()"
                aria-controls="mobile-sidebar-drawer"
                aria-label="Open navigation menu"
                class="lg:hidden inline-flex h-10 w-10 items-center justify-center rounded-[var(--radius-control)] border border-border-subtle bg-surface-card text-ink-secondary hover:bg-surface-elevated hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 cursor-pointer"
            >
                <x-ui.icon name="menu" />
            </button>

            {{-- Desktop Sidebar Collapse Trigger (>= lg) --}}
            <button
                type="button"
                @click="toggleCollapse()"
                :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                class="hidden lg:inline-flex h-9 w-9 items-center justify-center rounded-[var(--radius-control)] text-ink-muted hover:bg-surface-elevated hover:text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 transition cursor-pointer"
            >
                <x-ui.icon name="sidebar-toggle" />
            </button>

            {{-- Breadcrumbs / Current Page Label --}}
            <nav aria-label="Breadcrumb" class="min-w-0">
                <ol class="flex items-center gap-1.5 text-sm truncate">
                    <li class="hidden sm:inline-flex items-center text-ink-muted">
                        <a href="{{ route('dashboard') }}" class="hover:text-ink-primary transition">UniTrack</a>
                    </li>

                    @if (! empty($breadcrumbs))
                        @foreach ($breadcrumbs as $crumb)
                            <li class="hidden sm:inline text-ink-muted/60" aria-hidden="true">/</li>
                            <li class="truncate">
                                @if (! empty($crumb['url']) && ! $loop->last)
                                    <a href="{{ $crumb['url'] }}" class="text-ink-muted hover:text-ink-primary transition">
                                        {{ $crumb['label'] }}
                                    </a>
                                @else
                                    <span class="font-medium text-ink-primary">{{ $crumb['label'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    @elseif (! empty($title))
                        <li class="hidden sm:inline text-ink-muted/60" aria-hidden="true">/</li>
                        <li class="truncate font-medium text-ink-primary">{{ $title }}</li>
                    @endif
                </ol>
            </nav>
        </div>

        {{-- Right: Current Semester Pill + Role Badge + Profile Dropdown --}}
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @if ($currentSemester)
                <span
                    class="hidden md:inline-flex items-center gap-1.5 rounded-full bg-surface-card border border-border-subtle px-3 py-1 text-xs font-medium text-ink-secondary"
                    title="Current academic semester"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    <span>{{ $currentSemester->name }}</span>
                </span>
            @endif

            @if ($shellRole)
                <span class="hidden sm:inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $shellRole->badgeClasses() }}">
                    {{ $shellRole->label() }}
                </span>
            @endif

            @if ($shellUser)
                <div class="relative" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
                    <button
                        type="button"
                        @click="menuOpen = !menuOpen"
                        :aria-expanded="menuOpen.toString()"
                        aria-haspopup="menu"
                        class="inline-flex items-center gap-2 min-h-[40px] rounded-[var(--radius-control)] border border-border-subtle bg-surface-card hover:bg-surface-elevated px-2.5 sm:px-3 py-1.5 text-sm font-medium text-ink-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 transition cursor-pointer"
                    >
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-brand-tint text-[11px] font-bold text-brand-400 uppercase">
                            {{ mb_substr($shellUser->name, 0, 1) }}
                        </span>
                        <span class="hidden sm:inline max-w-[140px] truncate">{{ $shellUser->name }}</span>
                        <x-ui.icon name="chevron-down" class="text-ink-muted" />
                    </button>

                    <div
                        x-show="menuOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        @click.outside="menuOpen = false"
                        role="menu"
                        class="absolute right-0 mt-2 w-60 origin-top-right rounded-[var(--radius-card)] bg-surface-elevated border border-border-strong shadow-[var(--shadow-modal)] p-1.5 z-40"
                    >
                        <div class="px-3 py-2 border-b border-border-subtle mb-1">
                            <p class="text-sm font-semibold text-ink-primary truncate">{{ $shellUser->name }}</p>
                            <p class="text-xs font-mono text-brand-400 truncate mt-0.5">{{ $shellUser->primaryIdentifier() }}</p>
                            <p class="text-[11px] text-ink-muted truncate mt-0.5">
                                {{ $shellUser->hasNotificationEmail() ? $shellUser->email : 'Email alerts off (no email)' }}
                            </p>
                        </div>

                        <a
                            href="{{ route('profile.edit') }}"
                            role="menuitem"
                            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-ink-secondary hover:bg-surface-card hover:text-ink-primary transition"
                        >
                            <x-ui.icon name="user" class="w-4 h-4 text-ink-muted" />
                            <span>Profile Settings</span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                role="menuitem"
                                class="w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-rose-300 hover:bg-rose-500/15 transition cursor-pointer"
                            >
                                <x-ui.icon name="logout" class="w-4 h-4" />
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
