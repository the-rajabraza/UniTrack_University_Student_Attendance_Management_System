<x-app-layout
    :title="$portalTitle"
    :subtitle="$portalSubtitle"
    :breadcrumbs="[['label' => $portalTitle]]"
>
    @php
        $roleEnum = $user->roleEnum();
    @endphp

    <div class="space-y-6">
        {{-- Responsive Intrinsic Auto-Fit KPI Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,15rem),1fr))] gap-4 sm:gap-5">
            <x-ui.stat-card
                label="University ID"
                :value="$user->primaryIdentifier()"
                subtext="Primary UniTrack login identifier"
                accent="brand"
                icon="user"
            />

            <x-ui.stat-card
                label="Portal Role"
                :value="$roleEnum?->label() ?? 'User'"
                subtext="Protected via RBAC middleware & Policies"
                accent="sky"
                icon="shield"
            />

            <x-ui.stat-card
                label="Attendance Threshold"
                :value="number_format((float) config('unitrack.shortage_threshold', 75), 0) . '%'"
                subtext="Minimum standing before shortage alert"
                accent="emerald"
                icon="check"
            />

            <x-ui.stat-card
                label="Email Notifications"
                :value="$user->hasNotificationEmail() ? 'Active' : 'Off'"
                :subtext="$user->hasNotificationEmail() ? $user->email : 'Add an email in Profile to enable'"
                :accent="$user->hasNotificationEmail() ? 'emerald' : 'amber'"
                icon="alert"
            />
        </section>

        {{-- Account Standing & Design System Readiness Card --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <x-ui.card
                title="Welcome back, {{ $user->name }}"
                subtitle="UniTrack Dark Cozy Academic Shell & Component System are active across mobile, tablet, and desktop."
                class="lg:col-span-2"
            >
                <x-slot:actions>
                    @if ($roleEnum)
                        <x-ui.status-badge :enum="$roleEnum" />
                    @endif
                </x-slot:actions>

                <div class="space-y-4">
                    @if (! $user->hasNotificationEmail())
                        <x-ui.alert variant="info" title="Email-Only Notifications Are Currently Off">
                            No email address is saved on your account. Add an optional email in
                            <a href="{{ route('profile.edit') }}" class="font-semibold text-brand-400 hover:text-brand-300 underline underline-offset-2">Profile Settings</a>
                            if you want attendance shortage warnings (&lt;75%) or leave decision updates delivered by email.
                        </x-ui.alert>
                    @else
                        <x-ui.alert variant="success" title="Email-Only Notifications Active">
                            Automated alerts will be delivered strictly to <span class="font-mono text-ink-primary">{{ $user->email }}</span>.
                        </x-ui.alert>
                    @endif

                    <div class="rounded-[var(--radius-control)] bg-surface border border-border-subtle p-4 space-y-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-ink-muted">Attendance Standing Bar Preview (75% Marker)</p>
                        <x-ui.progress-bar :percentage="87.50" />
                    </div>
                </div>

                <x-slot:footer>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-ink-muted">Full academic CRUD, sub-60s bulk attendance marking, leave sync, and Chart.js analytics arrive in Phases 5–8.</p>
                        <x-ui.button :href="route('profile.edit')" variant="secondary" size="sm">
                            Manage Profile
                        </x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>

            <x-ui.card title="Quick Reference" subtitle="Locked UniTrack academic rules">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border-subtle">
                        <dt class="text-ink-muted">Shortage Threshold</dt>
                        <dd class="font-mono font-semibold text-ink-primary tabular-nums">75.00%</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border-subtle">
                        <dt class="text-ink-muted">Teacher Edit Window</dt>
                        <dd class="font-mono font-semibold text-ink-primary tabular-nums">{{ config('unitrack.teacher_edit_window_hours', 24) }} Hours</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-border-subtle">
                        <dt class="text-ink-muted">Late / Approved Leave</dt>
                        <dd class="text-emerald-300 font-medium">100% Credited</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-ink-muted">Audit Ledger</dt>
                        <dd class="text-brand-400 font-medium">Immutable</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
