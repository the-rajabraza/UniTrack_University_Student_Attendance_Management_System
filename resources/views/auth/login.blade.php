<x-guest-layout title="Sign In" maxWidth="max-w-md">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Welcome back
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted leading-relaxed">
            Sign in with your <span class="text-ink-secondary font-medium">Student ID</span>,
            <span class="text-ink-secondary font-medium">Employee ID</span>, or
            <span class="text-ink-secondary font-medium">Email</span>.
        </p>
    </div>

    @if (session('status'))
        <div class="mb-5 rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300" role="status">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf

        {{-- Flexible Identifier Field (Student ID / Employee ID / Optional Email) --}}
        <div>
            <label for="login" class="block text-sm font-medium text-ink-secondary mb-1.5">
                Student ID, Employee ID, or Email
            </label>
            <input
                id="login"
                name="login"
                type="text"
                value="{{ old('login') }}"
                required
                autofocus
                autocomplete="username"
                maxlength="191"
                placeholder="e.g. CSC-24S-050, FAC-1001, or email"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            @error('login')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password Input with Accessible Show/Hide Toggle --}}
        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-medium text-ink-secondary">
                    Password
                </label>
                @if (Route::has('password.request'))
                    <a
                        href="{{ route('password.request') }}"
                        class="text-xs font-medium text-brand-400 hover:text-brand-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 rounded"
                    >
                        Forgot password?
                    </a>
                @endif
            </div>

            <div class="relative">
                <input
                    id="password"
                    name="password"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong pl-3.5 pr-11 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                />
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-muted hover:text-ink-primary focus-visible:outline-none focus-visible:text-brand-400"
                >
                    <svg x-show="!showPassword" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Remember Session --}}
        <div class="flex items-center">
            <input
                id="remember_me"
                name="remember"
                type="checkbox"
                class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500 focus:ring-offset-surface-card"
            />
            <label for="remember_me" class="ml-2.5 text-sm text-ink-secondary select-none">
                Keep me signed in on this device
            </label>
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 active:bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-card cursor-pointer"
        >
            Sign In
        </button>
    </form>

    {{-- Student Self-Registration Link --}}
    <div class="mt-6 pt-5 border-t border-border-subtle space-y-2.5 text-center">
        <p class="text-sm text-ink-muted">
            New student?
            <a
                href="{{ route('register') }}"
                class="font-semibold text-brand-400 hover:text-brand-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 rounded"
            >
                Create a Student Account
            </a>
        </p>
        <p class="text-xs text-ink-muted/80">
            Faculty &amp; Administrator accounts are provisioned by the University Administrator.
        </p>
    </div>
</x-guest-layout>
