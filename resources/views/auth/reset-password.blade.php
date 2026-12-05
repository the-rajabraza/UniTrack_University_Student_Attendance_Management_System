<x-guest-layout title="Set New Password" maxWidth="max-w-md">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Set a new password
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted">
            Choose a strong password with at least 8 characters, mixed case, a number, and a symbol.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-ink-secondary mb-1.5">Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $request->email) }}"
                required
                autofocus
                autocomplete="email"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-ink-secondary mb-1.5">New Password</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-ink-secondary mb-1.5">Confirm Password</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white transition cursor-pointer"
        >
            Update Password
        </button>
    </form>
</x-guest-layout>
