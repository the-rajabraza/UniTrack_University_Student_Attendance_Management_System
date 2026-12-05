{{-- UniTrack Dark Cozy Academic Guest Layout (Auth Screens). --}}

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
        {{-- Subtle top academic blue atmospheric vignette (cozy, low eye-strain) --}}
        <div class="relative min-h-screen flex flex-col justify-center items-center px-4 py-8 sm:px-6 lg:px-8 overflow-x-clip">
            <div class="pointer-events-none fixed inset-x-0 top-0 h-80 bg-[radial-gradient(ellipse_at_top,rgba(37,99,235,0.16),transparent_68%)]" aria-hidden="true"></div>

            <div class="relative z-10 w-full {{ $maxWidth }}">
                {{-- UniTrack Brand Crest & Subtitle --}}
                <div class="flex flex-col items-center text-center mb-6 sm:mb-7">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-3 group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 rounded-xl p-1">
                        <x-application-logo class="w-11 h-11 shrink-0 transition-transform duration-200 group-hover:scale-105" />
                        <div class="text-left">
                            <span class="block text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
                                UniTrack
                            </span>
                            <span class="block text-xs font-medium text-brand-400 tracking-wide">
                                University Attendance Portal
                            </span>
                        </div>
                    </a>
                </div>

                {{-- Cozy Elevated Dark Card --}}
                <main class="w-full bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-5 sm:p-7">
                    {{ $slot }}
                </main>

                {{-- Subtle Academic Footer --}}
                <footer class="mt-6 text-center text-xs text-ink-muted">
                    <p>UniTrack &middot; University Student Attendance Management System</p>
                </footer>
            </div>
        </div>
    </body>
</html>
