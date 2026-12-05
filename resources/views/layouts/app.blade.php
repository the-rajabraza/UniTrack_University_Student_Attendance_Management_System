{{-- UniTrack Dark Cozy Academic Portal Layout (Starter Shell — expanded with Sidebar/Drawer in Phase 4.2). --}}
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
    </head>
    <body class="min-h-screen bg-canvas text-ink-primary font-sans antialiased selection:bg-brand-500/30 selection:text-white">
        @php
            $authUser = auth()->user();
            $roleEnum = $authUser?->roleEnum();
        @endphp

        <header class="sticky top-0 z-30 bg-surface/90 backdrop-blur-md border-b border-border-subtle">
            <div class="w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 rounded-lg">
                    <x-application-logo class="w-8 h-8 shrink-0" />
                    <span class="text-lg font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
                        UniTrack
                    </span>
                </a>

                @if ($authUser)
                    <div class="flex items-center gap-2.5 sm:gap-3.5">
                        @if ($roleEnum)
                            <span class="hidden sm:inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $roleEnum->badgeClasses() }}">
                                {{ $roleEnum->label() }}
                            </span>
                        @endif

                        <a
                            href="{{ route('profile.edit') }}"
                            class="inline-flex items-center min-h-[38px] rounded-[var(--radius-control)] border border-border-subtle bg-surface-card hover:bg-surface-elevated px-3 py-1.5 text-xs sm:text-sm font-medium text-ink-secondary transition"
                        >
                            Profile
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex items-center min-h-[38px] rounded-[var(--radius-control)] border border-border-strong bg-surface-elevated hover:bg-rose-500/15 hover:border-rose-500/40 hover:text-rose-300 px-3 py-1.5 text-xs sm:text-sm font-medium text-ink-secondary transition cursor-pointer"
                            >
                                Sign Out
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </header>

        <main class="w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            {{ $slot }}
        </main>
    </body>
</html>
