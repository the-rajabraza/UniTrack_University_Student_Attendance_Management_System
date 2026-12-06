<x-app-layout
    title="Administrator Attendance Override"
    :subtitle="$session->section->course->code . ' · ' . $session->section->name . ' — ' . $session->session_date->format('D, M j, Y') . ' (' . substr((string) $session->start_time, 0, 5) . '–' . substr((string) $session->end_time, 0, 5) . ')'"
    :breadcrumbs="[
        ['label' => 'Sections', 'url' => route('admin.sections.index')],
        ['label' => $session->section->name, 'url' => route('admin.sections.show', $session->section)],
        ['label' => 'Override Attendance'],
    ]"
>
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.sessions.toggle-lock', $session) }}">
            @csrf
            @method('PATCH')
            <x-ui.button type="submit" variant="secondary" size="sm">
                {{ $session->is_locked ? 'Unlock Session' : 'Lock Session' }}
            </x-ui.button>
        </form>
    </x-slot:actions>

    <div
        class="space-y-6 pb-8"
        x-data="attendanceSheet(@js($rosterRows), true)"
    >
        <x-ui.alert variant="warning" title="Administrator Override Mode — Mandatory Audit Reason">
            Every creation or status modification performed here bypasses the 24-hour teacher window and is permanently recorded in <code class="font-mono text-xs">attendance_audits</code> as <strong class="text-ink-primary">Admin Override</strong> alongside your account, timestamp, IP address, and justification.
        </x-ui.alert>

        @if ($rosterRows === [])
            <x-ui.card>
                <x-ui.empty-state
                    title="No active students enrolled"
                    description="Enroll active students into this section before recording attendance."
                    icon="users"
                >
                    <x-ui.button :href="route('admin.sections.show', $session->section)" variant="primary">
                        Manage Section Roster
                    </x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <form method="POST" action="{{ route('admin.sessions.attendance.store', $session) }}" class="space-y-5" novalidate>
                @csrf

                <x-ui.card padding="p-4 sm:p-5">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex-1 max-w-md">
                            <input
                                type="search"
                                x-model="query"
                                placeholder="Filter by student name or CSC-24S-050..."
                                aria-label="Filter students"
                                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                @click="markAllPresent()"
                                class="min-h-[42px] inline-flex items-center gap-2 rounded-[var(--radius-control)] bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 ring-1 ring-emerald-500/40 px-4 py-2 text-sm font-semibold transition cursor-pointer"
                            >
                                <x-ui.icon name="check" class="w-4 h-4" />
                                Mark All Present
                            </button>
                            <button
                                type="button"
                                @click="resetSheet()"
                                class="min-h-[42px] inline-flex items-center rounded-[var(--radius-control)] bg-surface-elevated hover:bg-surface-input text-ink-secondary border border-border-strong px-3.5 py-2 text-sm font-medium transition cursor-pointer"
                            >
                                Reset
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 pt-3.5 border-t border-border-subtle flex flex-wrap items-center gap-2 font-mono text-xs tabular-nums">
                        <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30">
                            Present: <strong x-text="counts.present"></strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30">
                            Absent: <strong x-text="counts.absent"></strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30">
                            Late: <strong x-text="counts.late"></strong>
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30">
                            Leave: <strong x-text="counts.leave"></strong>
                        </span>
                        <span x-show="counts.unmarked > 0" class="px-2.5 py-1 rounded-full bg-slate-500/20 text-ink-secondary ring-1 ring-border-strong">
                            Unmarked: <strong x-text="counts.unmarked"></strong>
                        </span>
                    </div>
                </x-ui.card>

                <x-form.error name="records" />

                <div class="rounded-[var(--radius-card)] bg-surface border border-border-subtle shadow-[var(--shadow-surface)] divide-y divide-border-subtle overflow-hidden">
                    <template x-for="(row, idx) in rows" :key="row.student_id">
                        <div x-show="matchesFilter(row)" class="p-4 sm:px-5 sm:py-3.5 hover:bg-surface-elevated/40 transition space-y-3">
                            <input type="hidden" :name="`records[${idx}][student_id]`" :value="row.student_id" />
                            <input type="hidden" :name="`records[${idx}][status]`" :value="row.status" />

                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-semibold text-ink-primary truncate" x-text="row.name"></p>
                                        <template x-if="row.has_approved_leave">
                                            <span class="inline-flex items-center rounded-full bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30 px-2 py-0.5 text-[11px] font-medium" x-text="row.leave_note"></span>
                                        </template>
                                    </div>
                                    <p class="text-xs font-mono text-brand-400 mt-0.5" x-text="row.roll_number"></p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="grid grid-cols-4 gap-1.5 flex-1 sm:flex-initial" role="group" :aria-label="'Override status for ' + row.name">
                                        <button
                                            type="button"
                                            @click="setStatus(idx, 'present')"
                                            :class="row.status === 'present' ? 'bg-emerald-500 text-slate-950 font-bold shadow-sm ring-2 ring-emerald-400/60' : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-emerald-300'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer"
                                        >
                                            <span class="sm:hidden">P</span><span class="hidden sm:inline">Present</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="setStatus(idx, 'absent')"
                                            :class="row.status === 'absent' ? 'bg-rose-500 text-white font-bold shadow-sm ring-2 ring-rose-400/60' : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-rose-300'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer"
                                        >
                                            <span class="sm:hidden">A</span><span class="hidden sm:inline">Absent</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="setStatus(idx, 'late')"
                                            :class="row.status === 'late' ? 'bg-amber-400 text-slate-950 font-bold shadow-sm ring-2 ring-amber-300/60' : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-amber-300'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer"
                                        >
                                            <span class="sm:hidden">L</span><span class="hidden sm:inline">Late</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="setStatus(idx, 'leave')"
                                            :class="row.status === 'leave' ? 'bg-sky-400 text-slate-950 font-bold shadow-sm ring-2 ring-sky-300/60' : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-sky-300'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer"
                                        >
                                            <span class="sm:hidden">LV</span><span class="hidden sm:inline">Leave</span>
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        @click="toggleRemarks(idx)"
                                        :class="row.remarks ? 'text-brand-400 border-brand-500/40 bg-brand-tint' : 'text-ink-muted border-border-strong bg-surface-input hover:text-ink-primary'"
                                        class="min-h-[44px] px-2.5 rounded-xl border text-xs font-medium transition cursor-pointer"
                                    >
                                        Note
                                    </button>
                                </div>
                            </div>

                            <div x-show="row.showRemarks" x-cloak class="pt-1">
                                <input
                                    type="text"
                                    :name="`records[${idx}][remarks]`"
                                    x-model="row.remarks"
                                    maxlength="255"
                                    placeholder="Optional note..."
                                    class="w-full min-h-[38px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3 py-1.5 text-xs text-ink-primary"
                                />
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Sticky Mandatory Override Reason & Submit Bar --}}
                <div class="sticky bottom-3 z-20 rounded-[var(--radius-card)] bg-surface-elevated/95 backdrop-blur-md border border-rose-500/40 p-4 shadow-xl space-y-3">
                    <x-form.textarea
                        name="reason"
                        label="Mandatory Override Justification (Logged to Audit Ledger)"
                        :rows="2"
                        :maxlength="500"
                        placeholder="Provide official reason for administrative attendance override (e.g., Registrar appeal approved, medical documentation verified)..."
                        required
                    />

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2.5 text-xs">
                            <x-ui.status-badge variant="rose" label="Admin Override Active" />
                            <span x-show="changedCount > 0" class="text-amber-300 font-medium">
                                <span x-text="changedCount" class="font-mono tabular-nums"></span> row(s) modified
                            </span>
                            <span x-show="counts.unmarked > 0" class="text-rose-300 font-medium">
                                <span x-text="counts.unmarked" class="font-mono tabular-nums"></span> student(s) still unmarked
                            </span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <x-ui.button :href="route('admin.sections.show', $session->section)" variant="secondary">
                                Cancel
                            </x-ui.button>
                            <x-ui.button type="submit" variant="primary" x-bind:disabled="!isComplete">
                                Commit Audited Override
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </form>
        @endif

        @if ($recentAudits->isNotEmpty())
            <x-ui.card title="Session Audit Ledger" subtitle="Immutable chronological log for this class session.">
                <div class="divide-y divide-border-subtle text-sm">
                    @foreach ($recentAudits as $audit)
                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.status-badge :enum="$audit->action" />
                                    <span class="font-medium text-ink-primary">{{ $audit->attendance->student->name }}</span>
                                    <span class="font-mono text-xs text-brand-400">({{ $audit->attendance->student->roll_number }})</span>
                                    <span class="text-xs text-ink-muted">
                                        @if ($audit->old_status)
                                            {{ $audit->old_status->label() }} &rarr;
                                        @endif
                                        <strong class="text-ink-primary">{{ $audit->new_status->label() }}</strong>
                                    </span>
                                </div>
                                @if ($audit->reason)
                                    <p class="text-xs text-ink-secondary">Reason: {{ $audit->reason }}</p>
                                @endif
                            </div>

                            <div class="text-xs font-mono tabular-nums text-ink-muted whitespace-nowrap">
                                {{ $audit->actor->name }} &middot; {{ $audit->ip_address ?? 'N/A' }} &middot; {{ $audit->created_at->format('M j, H:i') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
