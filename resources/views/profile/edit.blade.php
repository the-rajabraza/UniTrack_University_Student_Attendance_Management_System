<x-app-layout title="Profile Settings">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
                    Profile Settings
                </h1>
                <p class="mt-1 text-sm text-ink-muted">
                    Update your contact details, optional notification email, or password.
                </p>
            </div>
            <a
                href="{{ route('dashboard') }}"
                class="inline-flex items-center justify-center min-h-[40px] rounded-[var(--radius-control)] border border-border-strong bg-surface-card hover:bg-surface-elevated px-3.5 py-2 text-sm font-medium text-ink-secondary transition"
            >
                &larr; Back to Portal
            </a>
        </div>

        {{-- Profile Information Card --}}
        <section class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-5 sm:p-7">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-5">
                <div>
                    <h2 class="text-base font-semibold text-ink-primary">Personal &amp; Alert Information</h2>
                    <p class="text-xs text-ink-muted mt-0.5">Your university ID and role are managed by the institution and cannot be edited here.</p>
                </div>

                @if ($user->hasNotificationEmail())
                    <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-1 text-xs font-medium text-emerald-300 ring-1 ring-emerald-500/30 self-start">
                        Email Alerts Active
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-slate-500/15 px-2.5 py-1 text-xs font-medium text-slate-300 ring-1 ring-slate-500/30 self-start">
                        Email Alerts Off
                    </span>
                @endif
            </div>

            @if (session('status') === 'profile-updated')
                <div class="mb-5 rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300" role="status">
                    Profile information updated successfully.
                </div>
            @endif

            {{-- Locked Institutional Identity Readout --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5 rounded-[var(--radius-control)] bg-surface border border-border-subtle p-4">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-ink-muted">University ID</p>
                    <p class="mt-0.5 text-sm font-mono font-semibold text-ink-primary">{{ $user->primaryIdentifier() }}</p>
                </div>
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-ink-muted">Role &amp; Department</p>
                    <p class="mt-0.5 text-sm font-medium text-ink-primary">
                        {{ $user->roleEnum()?->label() ?? 'User' }}
                        @if ($user->department)
                            <span class="text-ink-muted">&middot; {{ $user->department->name }}</span>
                        @endif
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4" novalidate>
                @csrf
                @method('PATCH')

                <div x-data="strictInput('personName', @js(old('name', $user->name)))">
                    <label for="name" class="block text-sm font-medium text-ink-secondary mb-1.5">Full Name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        x-model="value"
                        @input="format($event)"
                        required
                        maxlength="120"
                        class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                    />
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="email" class="block text-sm font-medium text-ink-secondary mb-1.5">
                            Email Address <span class="text-xs font-normal text-ink-muted">(Optional)</span>
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="191"
                            placeholder="Leave blank to disable email alerts"
                            class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                        />
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="strictInput('phone', @js(old('phone', $user->phone ?? '')))">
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
                            placeholder="+923001234567"
                            class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm font-mono text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                        />
                        @error('phone')
                            <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white transition cursor-pointer"
                    >
                        Save Profile
                    </button>
                </div>
            </form>
        </section>

        {{-- Update Password Card --}}
        <section class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-5 sm:p-7">
            <h2 class="text-base font-semibold text-ink-primary mb-1">Update Password</h2>
            <p class="text-xs text-ink-muted mb-5">
                Use at least 8 characters with uppercase, lowercase, a number, and a symbol.
            </p>

            @if (session('status') === 'password-updated')
                <div class="mb-5 rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300" role="status">
                    Password updated successfully.
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="update_password_current_password" class="block text-sm font-medium text-ink-secondary mb-1.5">Current Password</label>
                    <input
                        id="update_password_current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                    />
                    @if ($errors->updatePassword->has('current_password'))
                        <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $errors->updatePassword->first('current_password') }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="update_password_password" class="block text-sm font-medium text-ink-secondary mb-1.5">New Password</label>
                        <input
                            id="update_password_password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                        />
                        @if ($errors->updatePassword->has('password'))
                            <p class="mt-1.5 text-xs font-medium text-rose-300" role="alert">{{ $errors->updatePassword->first('password') }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="update_password_password_confirmation" class="block text-sm font-medium text-ink-secondary mb-1.5">Confirm Password</label>
                        <input
                            id="update_password_password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            required
                            class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2.5 text-sm text-ink-primary focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30 transition"
                        />
                    </div>
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="min-h-[44px] inline-flex items-center justify-center rounded-[var(--radius-control)] bg-brand-600 hover:bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white transition cursor-pointer"
                    >
                        Update Password
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
