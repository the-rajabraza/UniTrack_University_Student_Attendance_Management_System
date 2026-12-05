<x-app-layout :title="$portalTitle">
    @php
        $roleEnum = $user->roleEnum();
    @endphp

    <div class="space-y-6">
        {{-- Portal Welcome Banner --}}
        <section class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] shadow-[var(--shadow-card)] p-5 sm:p-7">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    @if ($roleEnum)
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $roleEnum->badgeClasses() }} mb-2.5">
                            {{ $roleEnum->label() }}
                        </span>
                    @endif
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-ink-primary" style="font-family: var(--font-display);">
                        {{ $portalTitle }}
                    </h1>
                    <p class="mt-1.5 text-sm text-ink-muted max-w-2xl leading-relaxed">
                        {{ $portalSubtitle }}
                    </p>
                </div>

                <div class="rounded-[var(--radius-control)] bg-surface border border-border-subtle px-4 py-3 text-left sm:text-right shrink-0">
                    <p class="text-xs text-ink-muted">Signed in as</p>
                    <p class="text-sm font-semibold text-ink-primary mt-0.5">{{ $user->name }}</p>
                    <p class="text-xs font-mono text-brand-400 mt-0.5">{{ $user->primaryIdentifier() }}</p>
                </div>
            </div>
        </section>

        {{-- Account & Email Notification Status Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,16rem),1fr))] gap-4 sm:gap-5">
            <div class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">University Identifier</p>
                <p class="mt-2 text-lg font-mono font-semibold text-ink-primary">{{ $user->primaryIdentifier() }}</p>
                <p class="mt-1 text-xs text-ink-muted">Used for fast UniTrack sign-in</p>
            </div>

            <div class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Email Alerts Status</p>
                @if ($user->hasNotificationEmail())
                    <p class="mt-2 inline-flex items-center rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-300 ring-1 ring-emerald-500/30">
                        Active &middot; {{ $user->email }}
                    </p>
                    <p class="mt-2 text-xs text-ink-muted">Email-only shortage &amp; leave alerts enabled.</p>
                @else
                    <p class="mt-2 inline-flex items-center rounded-full bg-slate-500/15 px-2.5 py-0.5 text-xs font-medium text-slate-300 ring-1 ring-slate-500/30">
                        Off &middot; No email added
                    </p>
                    <p class="mt-2 text-xs text-ink-muted">
                        Add an optional email in <a href="{{ route('profile.edit') }}" class="text-brand-400 hover:text-brand-300 font-medium">Profile settings</a> to receive alerts.
                    </p>
                @endif
            </div>

            <div class="bg-surface-card border border-border-subtle rounded-[var(--radius-card)] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">Portal Modules</p>
                <p class="mt-2 text-sm font-semibold text-ink-primary">Authentication &amp; RBAC Verified</p>
                <p class="mt-1 text-xs text-ink-muted">Full App Shell, Academic CRUD, Attendance Marking &amp; Analytics arrive in Phases 4–8.</p>
            </div>
        </section>
    </div>
</x-app-layout>
