<x-guest-layout title="Student Registration" maxWidth="max-w-xl">
    <div class="mb-6">
        <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-300 ring-1 ring-emerald-500/30 mb-3">
            Student Self-Registration
        </span>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
            Create your UniTrack account
        </h1>
        <p class="mt-1.5 text-sm text-ink-muted leading-relaxed">
            Register with your official university Student ID to monitor live course attendance and submit leave requests.
        </p>
    </div>

    <form
        method="POST"
        action="{{ route('register') }}"
        class="space-y-4"
        x-data="{
            password: '',
            showPassword: false,
            get hasMinLength() { return this.password.length >= 8; },
            get hasUpper() { return /[A-Z]/.test(this.password); },
            get hasLower() { return /[a-z]/.test(this.password); },
            get hasDigit() { return /[0-9]/.test(this.password); },
            get hasSymbol() { return /[^A-Za-z0-9]/.test(this.password); },
        }"
        novalidate
    >
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- Full Name (Strict Person Name Filter) --}}
            <div x-data="strictInput('personName', @js(old('name', '')))">
                <label for="name" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Full Name <span class="text-rose-400">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    x-model="value"
                    @input="format($event)"
                    required
                    autofocus
                    autocomplete="name"
                    maxlength="120"
                    placeholder="e.g. Hamza Ali"
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                />
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Student ID (Auto-Dash CSC-24S-050 Mask) --}}
            <div x-data="strictInput('studentId', @js(old('roll_number', '')))">
                <label for="roll_number" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Student ID <span class="text-rose-400">*</span>
                </label>
                <input
                    id="roll_number"
                    name="roll_number"
                    type="text"
                    x-model="value"
                    @input="format($event)"
                    required
                    maxlength="11"
                    autocomplete="username"
                    placeholder="CSC-24S-050"
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm font-mono uppercase tracking-wider text-ink-primary placeholder:text-ink-muted/60 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                />
                <p class="mt-1 text-[11px] text-ink-muted">Format: <span class="font-mono text-ink-secondary">CSC-24S-050</span> (hyphens insert automatically)</p>
                @error('roll_number')
                    <p class="mt-1 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {{-- Active Department Selector --}}
            <div>
                <label for="department_id" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Department <span class="text-rose-400">*</span>
                </label>
                <select
                    id="department_id"
                    name="department_id"
                    required
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                >
                    <option value="">Select department</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                            {{ $department->code }} — {{ $department->name }}
                        </option>
                    @endforeach
                </select>
                @error('department_id')
                    <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                @enderror
            </div>

            {{-- Optional Phone (Digits + Optional Leading + Only) --}}
            <div x-data="strictInput('phone', @js(old('phone', '')))">
                <label for="phone" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Phone <span class="text-xs font-normal text-ink-muted">(Optional)</span>
                </label>
                <input
                    id="phone"
                    name="phone"
                    type="tel"
                    inputmode="tel"
                    x-model="value"
                    @input="format($event)"
                    maxlength="16"
                    autocomplete="tel"
                    placeholder="+923001234567"
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm font-mono text-ink-primary placeholder:text-ink-muted/60 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                />
                @error('phone')
                    <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Optional Email Address (Controls Email-Only Alerts) --}}
        <div>
            <label for="email" class="block text-sm font-medium text-ink-secondary mb-1.5">
                Email Address <span class="text-xs font-normal text-brand-400">(Optional — enables Email alerts)</span>
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                maxlength="191"
                autocomplete="email"
                placeholder="student@unitrack.edu (optional)"
                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
            />
            <p class="mt-1.5 text-xs text-ink-muted leading-relaxed">
                UniTrack sends <strong class="text-ink-secondary font-medium">Email-only notifications</strong> (attendance shortage warnings below 75% and leave updates) exclusively if you add an email. You can also add or remove it later in Profile settings.
            </p>
            @error('email')
                <p class="mt-1 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password & Confirmation --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Password <span class="text-rose-400">*</span>
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        x-model="password"
                        required
                        autocomplete="new-password"
                        placeholder="Strong password"
                        class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong pl-3.5 pr-11 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-ink-muted hover:text-ink-primary"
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

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-ink-secondary mb-1.5">
                    Confirm Password <span class="text-rose-400">*</span>
                </label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    :type="showPassword ? 'text' : 'password'"
                    required
                    autocomplete="new-password"
                    placeholder="Repeat password"
                    class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                />
            </div>
        </div>

        {{-- Live Password Strength Checklist --}}
        <div class="rounded-[var(--radius-control)] bg-surface/80 border border-border-subtle px-3.5 py-2.5">
            <p class="text-[11px] font-medium text-ink-muted uppercase tracking-wider mb-1.5">Password Requirements</p>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                <span :class="hasMinLength ? 'text-emerald-300' : 'text-ink-muted'">8+ chars</span>
                <span :class="hasUpper ? 'text-emerald-300' : 'text-ink-muted'">Uppercase</span>
                <span :class="hasLower ? 'text-emerald-300' : 'text-ink-muted'">Lowercase</span>
                <span :class="hasDigit ? 'text-emerald-300' : 'text-ink-muted'">Number</span>
                <span :class="hasSymbol ? 'text-emerald-300' : 'text-ink-muted'">Symbol</span>
            </div>
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 active:bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 focus-visible:ring-offset-surface-card cursor-pointer"
        >
            Create Student Account
        </button>
    </form>

    <div class="mt-5 pt-4 border-t border-border-subtle text-center">
        <p class="text-sm text-ink-muted">
            Already registered?
            <a href="{{ route('login') }}" class="font-semibold text-brand-400 hover:text-brand-300">
                Sign in instead
            </a>
        </p>
    </div>
</x-guest-layout>
