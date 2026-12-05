{{--
    UniTrack Branded Dark Academic Error Layout (`403`, `404`, `419`, `429`, `500`).
    Includes resilient inline dark fallback variables so even critical 500 errors render
    in UniTrack's midnight-slate blue & white aesthetic without leaking debug details.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('code') &middot; @yield('title') — UniTrack</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css'])
        @endif

        <style>
            :root { color-scheme: dark; }
            body {
                margin: 0;
                min-height: 100vh;
                background-color: #0B1120;
                color: #F8FAFC;
                font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif;
                -webkit-font-smoothing: antialiased;
            }
        </style>
    </head>
    <body class="min-h-screen bg-canvas text-ink-primary flex items-center justify-center px-4 py-10 sm:px-6">
        <div class="pointer-events-none fixed inset-x-0 top-0 h-80 bg-[radial-gradient(ellipse_at_top,rgba(37,99,235,0.16),transparent_68%)]" aria-hidden="true"></div>

        <main class="relative z-10 w-full max-w-lg text-center">
            <div class="inline-flex items-center gap-2.5 mb-6">
                <x-application-logo class="w-10 h-10" />
                <span class="text-xl font-bold tracking-tight text-ink-primary" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, sans-serif;">
                    UniTrack
                </span>
            </div>

            <div class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-6 sm:p-8">
                <span class="inline-flex items-center rounded-full bg-brand-tint px-3 py-1 text-xs font-mono font-semibold text-brand-400 ring-1 ring-brand-500/30 mb-4">
                    HTTP @yield('code')
                </span>

                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink-primary" style="font-family: 'Plus Jakarta Sans', ui-sans-serif, sans-serif;">
                    @yield('title')
                </h1>

                <p class="mt-3 text-sm text-ink-muted leading-relaxed">
                    @yield('message')
                </p>

                <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3">
                    @yield('actions')
                </div>
            </div>

            <p class="mt-6 text-xs text-ink-muted">
                UniTrack &middot; University Student Attendance Management System
            </p>
        </main>
    </body>
</html>
