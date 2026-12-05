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
            title="Personal &amp; Alert Information"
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
