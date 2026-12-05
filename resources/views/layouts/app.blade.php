{{--
    UniTrack Fluid Responsive Dark Cozy Academic App Shell (`layouts.app`).
    Adapts intrinsically across phones (320px+), tablets (768px+), laptops, and ultrawides (2560px+).
    Variables hydrated by AppLayout & AppShellComposer: $title, $subtitle, $breadcrumbs, $navGroups, $shellUser, $shellRole, $currentSemester.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ? $title . ' — UniTrack' : 'UniTrack — University Student Attendance Management System' }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body
        x-data="appShell()"
        x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)"
        @keydown.escape.window="closeMobileDrawer()"
        class="min-h-screen bg-canvas text-ink-primary font-sans antialiased selection:bg-brand-500/30 selection:text-white"
    >
        <div class="min-h-screen flex">
            {{-- Desktop Persistent Collapsible Left Sidebar (>= lg) --}}
            <aside
                :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'"
                class="hidden lg:flex lg:flex-col lg:fixed lg:inset-y-0 lg:z-30 bg-surface border-r border-border-subtle transition-[width] duration-200"
                aria-label="Desktop sidebar"
            >
                @include('layouts.partials.sidebar-nav', ['isMobile' => false])
            </aside>

            {{-- Mobile & Tablet Slide-Over Drawer (< lg) --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                id="mobile-sidebar-drawer"
                class="fixed inset-0 z-50 lg:hidden"
                role="dialog"
                aria-modal="true"
                aria-label="Mobile navigation drawer"
            >
                {{-- Backdrop Scrim --}}
                <div
                    x-show="sidebarOpen"
                    x-transition:enter="transition-opacity ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="closeMobileDrawer()"
                    class="fixed inset-0 bg-canvas/80 backdrop-blur-sm"
                    aria-hidden="true"
                ></div>

                {{-- Drawer Panel --}}
                <aside
                    x-show="sidebarOpen"
                    x-transition:enter="transition ease-out duration-200 transform"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:enter-end="translate-x-0"
                    x-transition:leave="transition ease-in duration-150 transform"
                    x-transition:leave-start="translate-x-0"
                    x-transition:leave-end="-translate-x-full"
                    class="relative flex w-72 max-w-[85vw] h-full flex-col bg-surface border-r border-border-strong shadow-[var(--shadow-modal)]"
                >
                    @include('layouts.partials.sidebar-nav', ['isMobile' => true])
                </aside>
            </div>

            {{-- Main Content Column (Shifts dynamically with Desktop Sidebar width) --}}
            <div
                :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
                class="flex-1 flex flex-col min-w-0 min-h-screen transition-[padding] duration-200"
            >
                @include('layouts.partials.topbar')

                <main class="flex-1 w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-7">
                    {{-- Optional Page Header & Action Bar --}}
                    @if (isset($header) || $title)
                        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="min-w-0">
                                @if (isset($header))
                                    {{ $header }}
                                @else
                                    <h1 class="text-page-title font-bold tracking-tight text-ink-primary">
                                        {{ $title }}
                                    </h1>
                                    @if ($subtitle)
                                        <p class="mt-1 text-sm text-ink-muted max-w-2xl leading-relaxed">
                                            {{ $subtitle }}
                                        </p>
                                    @endif
                                @endif
                            </div>

                            @isset($actions)
                                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                    {{ $actions }}
                                </div>
                            @endisset
                        </div>
                    @endif

                    {{ $slot }}
                </main>

                <footer class="border-t border-border-subtle/70 py-4 px-4 sm:px-6 lg:px-8">
                    <div class="w-full max-w-[1600px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-ink-muted">
                        <p>UniTrack &middot; University Student Attendance Management System</p>
                        <p class="font-mono text-[11px] text-ink-muted/80">Threshold: {{ number_format((float) config('unitrack.shortage_threshold', 75), 0) }}% &middot; Edit Window: {{ config('unitrack.teacher_edit_window_hours', 24) }}h</p>
                    </div>
                </footer>
            </div>
        </div>

        @include('layouts.partials.flash-toasts')

        @stack('scripts')
    </body>
</html>
