<x-guest-layout title="Reset Password" maxWidth="max-w-md">
    <div class="mb-5">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Reset your password
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted leading-relaxed">
            Enter the email address saved on your UniTrack account and we will send a password reset link.
        </p>
    </div>

    <div class="mb-5 rounded-[var(--radius-control)] bg-brand-tint/60 border border-brand-500/25 px-3.5 py-3 text-xs text-ink-secondary leading-relaxed">
        No email added on your account? Please contact your University Administrator to reset your password safely.
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-ink-secondary mb-1.5">
                Email Address
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                placeholder="you@unitrack.edu"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 cursor-pointer"
        >
            Send Password Reset Link
        </button>
    </form>

    <div class="mt-5 pt-4 border-t border-border-subtle text-center">
        <a href="{{ route('login') }}" class="text-sm font-medium text-brand-400 hover:text-brand-300">
            &larr; Back to Sign In
        </a>
    </div>
</x-guest-layout>
