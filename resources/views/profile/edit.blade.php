<x-app-layout
    title="Profile Settings"
    subtitle="Manage your contact details, optional notification email, and account password."
    :breadcrumbs="[['label' => 'Profile Settings']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('dashboard')" variant="secondary" size="sm">
            &larr; Back to Portal
        </x-ui.button>
    </x-slot:actions>

    <div class="max-w-3xl space-y-6">
        {{-- Profile Information Card --}}
        <x-ui.card
            title="Personal & Alert Information"
            subtitle="Your university ID and institutional role are managed by the Administrator."
        >
            <x-slot:actions>
                @if ($user->hasNotificationEmail())
                    <x-ui.status-badge variant="emerald" label="Email Alerts Active" />
                @else
                    <x-ui.status-badge variant="slate" label="Email Alerts Off" />
                @endif
            </x-slot:actions>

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

                <x-form.text-input
                    name="name"
                    label="Full Name"
                    mode="personName"
                    :value="$user->name"
                    maxlength="120"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.text-input
                        name="email"
                        type="email"
                        label="Email Address"
                        optionalTag="(Optional)"
                        :value="$user->email"
                        maxlength="191"
                        placeholder="Leave blank to disable email alerts"
                        hint="UniTrack sends Email-only alerts strictly when an email is saved."
                    />

                    <x-form.phone-input
                        name="phone"
                        label="Phone"
                        optionalTag="(Optional)"
                        :value="$user->phone"
                    />
                </div>

                <div class="pt-2">
                    <x-ui.button type="submit" variant="primary">
                        Save Profile
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Email Notification Status Card (Email-Only Channel Policy) --}}
        <x-ui.card
            title="Email Notification Status"
            subtitle="UniTrack sends Email-only alerts strictly when an email address is saved on your account — zero in-app, SMS, or push notifications."
        >
            <x-slot:actions>
                @if ($user->hasNotificationEmail())
                    <x-ui.status-badge variant="emerald" :label="'Email Alerts Active (' . $user->email . ')'" />
                @else
                    <x-ui.status-badge variant="slate" label="Email Alerts Off — No email added" />
                @endif
            </x-slot:actions>

            @if ($user->hasNotificationEmail())
                <div class="rounded-[var(--radius-control)] bg-emerald-500/10 border border-emerald-500/25 p-4 text-xs text-emerald-200 leading-relaxed space-y-1.5">
                    <p class="font-semibold text-emerald-300">
                        Email delivery is enabled for <span class="font-mono">{{ $user->email }}</span>.
                    </p>
                    <p class="text-ink-secondary">
                        @if ($user->isStudent())
                            You will receive automated emails whenever your course attendance drops below {{ number_format((float) config('unitrack.shortage_threshold', 75.00), 2) }}% (24-hour cooldown) and when an instructor approves or rejects your leave request.
                        @elseif ($user->isTeacher())
                            You will receive an email whenever an enrolled student submits a new leave request for one of your assigned sections.
                        @else
                            Your optional email is active for account notices and self-service password resets.
                        @endif
                        Clear the Email Address field above and save if you prefer to opt out.
                    </p>
                </div>
            @else
                <div class="rounded-[var(--radius-control)] bg-surface border border-border-subtle p-4 text-xs text-ink-secondary leading-relaxed space-y-1.5">
                    <p class="font-semibold text-ink-primary">No email address is currently on file.</p>
                    <p>
                        UniTrack will silently skip all outgoing email alerts for your account with zero errors.
                        Add an optional email address in <strong class="text-ink-primary">Personal &amp; Alert Information</strong> above at any time to receive
                        @if ($user->isStudent())
                            &lt;75% attendance shortage warnings, leave approval updates,
                        @elseif ($user->isTeacher())
                            new student leave request notices,
                        @else
                            account notifications
                        @endif
                        and self-service password resets.
                    </p>
                </div>
            @endif
        </x-ui.card>

        {{-- Update Password Card --}}
        <x-ui.card
            title="Update Password"
            subtitle="Use at least 8 characters with uppercase, lowercase, a number, and a symbol."
        >
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-form.text-input
                    id="update_password_current_password"
                    name="current_password"
                    type="password"
                    label="Current Password"
                    bag="updatePassword"
                    autocomplete="current-password"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.text-input
                        id="update_password_password"
                        name="password"
                        type="password"
                        label="New Password"
                        bag="updatePassword"
                        autocomplete="new-password"
                        required
                    />

                    <x-form.text-input
                        id="update_password_password_confirmation"
                        name="password_confirmation"
                        type="password"
                        label="Confirm Password"
                        bag="updatePassword"
                        autocomplete="new-password"
                        required
                    />
                </div>

                <div class="pt-2">
                    <x-ui.button type="submit" variant="primary">
                        Update Password
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
