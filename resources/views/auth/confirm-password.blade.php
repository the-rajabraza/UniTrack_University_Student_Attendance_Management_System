<x-guest-layout title="Confirm Password" maxWidth="max-w-md">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Confirm your password
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted leading-relaxed">
            This is a protected area of UniTrack. Please confirm your current password before continuing.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-ink-secondary mb-1.5">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition cursor-pointer"
        >
            Confirm &amp; Continue
        </button>
    </form>
</x-guest-layout>
