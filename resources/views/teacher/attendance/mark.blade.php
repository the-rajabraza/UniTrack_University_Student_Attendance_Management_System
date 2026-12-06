<x-app-layout
    :title="$isEditableByTeacher ? ($isMarked ? 'Edit Attendance Sheet' : 'Mark Attendance') : 'View Attendance Sheet'"
    :subtitle="$session->section->course->code . ' · ' . $session->section->name . ' — ' . $session->session_date->format('D, M j, Y') . ' (' . substr((string) $session->start_time, 0, 5) . '–' . substr((string) $session->end_time, 0, 5) . ')'"
    :breadcrumbs="[
        ['label' => 'My Sections', 'url' => route('teacher.sections.index')],
        ['label' => $session->section->course->code . ' · ' . $session->section->name, 'url' => route('teacher.sections.show', $session->section)],
        ['label' => $session->session_date->format('M j, Y')],
    ]"
>
    @php
        $expiresAt = $session->editWindowExpiresAt();
        $remainingMinutes = $isEditableByTeacher ? max(0, (int) now()->diffInMinutes($expiresAt, false)) : 0;
        $remainingWindowLabel = sprintf('%dh %02dm', intdiv($remainingMinutes, 60), $remainingMinutes % 60);
    @endphp

    <div
        class="space-y-6 pb-8"
        x-data="attendanceSheet(@js($rosterRows), @js($isEditableByTeacher))"
    >
        {{-- Temporal Edit Window / Lock Banner --}}
        @if ($session->is_locked)
            <x-ui.alert variant="danger" title="Session Locked by Administrator">
                This class session has been manually locked against edits. Contact an Administrator if an audited override is required.
            </x-ui.alert>
        @elseif (! $isEditableByTeacher)
            <x-ui.alert variant="warning" title="24-Hour Teacher Edit Window Closed">
                Attendance for this session is now read-only (window closed {{ $expiresAt->format('M j, Y H:i') }}). Contact an Administrator for an audited override.
            </x-ui.alert>
        @endif

        @if ($rosterRows === [])
            <x-ui.card>
                <x-ui.empty-state
                    title="No active students enrolled"
                    description="Ask an Administrator to enroll active students in this section before marking attendance."
                    icon="users"
                />
            </x-ui.card>
        @else
            <form method="POST" action="{{ route('teacher.sessions.attendance.store', $session) }}" class="space-y-5" novalidate>
                @csrf

                {{-- Command Toolbar: Live Search + One-Tap Bulk Actions + Instant Counters --}}
                <x-ui.card padding="p-4 sm:p-5">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex-1 max-w-md">
                            <input
                                type="search"
                                x-model="query"
                                placeholder="Quick filter by student name or CSC-24S-050..."
                                aria-label="Filter students by name or Student ID"
                                class="w-full min-h-[44px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                            />
                        </div>

                        @if ($isEditableByTeacher)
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
                        @endif
                    </div>

                    {{-- Live Counter Pills --}}
                    <div class="mt-4 pt-3.5 border-t border-border-subtle flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 font-mono text-xs tabular-nums">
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
                            <span
                                x-show="counts.unmarked > 0"
                                class="px-2.5 py-1 rounded-full bg-slate-500/20 text-ink-secondary ring-1 ring-border-strong"
                            >
                                Unmarked: <strong x-text="counts.unmarked"></strong>
                            </span>
                        </div>

                        @if ($session->topic)
                            <p class="text-xs text-ink-muted truncate max-w-sm">
                                Topic: <span class="text-ink-secondary">{{ $session->topic }}</span>
                            </p>
                        @endif
                    </div>
                </x-ui.card>

                <x-form.error name="records" />

                {{-- Touch-First Student Roster Sheet --}}
                <div class="rounded-[var(--radius-card)] bg-surface border border-border-subtle shadow-[var(--shadow-surface)] divide-y divide-border-subtle overflow-hidden">
                    <template x-for="(row, idx) in rows" :key="row.student_id">
                        <div
                            x-show="matchesFilter(row)"
                            class="p-4 sm:px-5 sm:py-3.5 hover:bg-surface-elevated/40 transition space-y-3"
                        >
                            <input type="hidden" :name="`records[${idx}][student_id]`" :value="row.student_id" />
                            <input type="hidden" :name="`records[${idx}][status]`" :value="row.status" />

                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                {{-- Student Identity + Approved Leave Indicator --}}
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <p class="font-semibold text-ink-primary truncate" x-text="row.name"></p>
                                        <template x-if="row.has_approved_leave">
                                            <span
                                                class="inline-flex items-center rounded-full bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30 px-2 py-0.5 text-[11px] font-medium"
                                                x-text="row.leave_note"
                                            ></span>
                                        </template>
                                    </div>
                                    <p class="text-xs font-mono text-brand-400 mt-0.5">
                                        <span x-text="row.roll_number"></span>
                                        <template x-if="row.department_code">
                                            <span class="text-ink-muted" x-text="' · ' + row.department_code"></span>
                                        </template>
                                    </p>
                                </div>

                                {{-- 44x44px+ Touch-First Segmented Controls + Note Toggle --}}
                                <div class="flex items-center gap-2">
                                    <div class="grid grid-cols-4 gap-1.5 flex-1 sm:flex-initial" role="group" :aria-label="'Attendance status for ' + row.name">
                                        <button
                                            type="button"
                                            :disabled="!editable"
                                            @click="setStatus(idx, 'present')"
                                            :aria-pressed="row.status === 'present'"
                                            :class="row.status === 'present'
                                                ? 'bg-emerald-500 text-slate-950 font-bold shadow-sm ring-2 ring-emerald-400/60'
                                                : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-emerald-300 hover:border-emerald-500/40'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                        >
                                            <span class="sm:hidden">P</span>
                                            <span class="hidden sm:inline">Present</span>
                                        </button>

                                        <button
                                            type="button"
                                            :disabled="!editable"
                                            @click="setStatus(idx, 'absent')"
                                            :aria-pressed="row.status === 'absent'"
                                            :class="row.status === 'absent'
                                                ? 'bg-rose-500 text-white font-bold shadow-sm ring-2 ring-rose-400/60'
                                                : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-rose-300 hover:border-rose-500/40'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                        >
                                            <span class="sm:hidden">A</span>
                                            <span class="hidden sm:inline">Absent</span>
                                        </button>

                                        <button
                                            type="button"
                                            :disabled="!editable"
                                            @click="setStatus(idx, 'late')"
                                            :aria-pressed="row.status === 'late'"
                                            :class="row.status === 'late'
                                                ? 'bg-amber-400 text-slate-950 font-bold shadow-sm ring-2 ring-amber-300/60'
                                                : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-amber-300 hover:border-amber-500/40'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                        >
                                            <span class="sm:hidden">L</span>
                                            <span class="hidden sm:inline">Late</span>
                                        </button>

                                        <button
                                            type="button"
                                            :disabled="!editable"
                                            @click="setStatus(idx, 'leave')"
                                            :aria-pressed="row.status === 'leave'"
                                            :class="row.status === 'leave'
                                                ? 'bg-sky-400 text-slate-950 font-bold shadow-sm ring-2 ring-sky-300/60'
                                                : 'bg-surface-input text-ink-secondary border border-border-strong hover:text-sky-300 hover:border-sky-500/40'"
                                            class="min-h-[44px] min-w-[48px] sm:px-3.5 rounded-xl text-xs sm:text-sm font-medium transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                                        >
                                            <span class="sm:hidden">LV</span>
                                            <span class="hidden sm:inline">Leave</span>
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        @click="toggleRemarks(idx)"
                                        :class="row.remarks ? 'text-brand-400 border-brand-500/40 bg-brand-tint' : 'text-ink-muted border-border-strong bg-surface-input hover:text-ink-primary'"
                                        class="min-h-[44px] px-2.5 rounded-xl border text-xs font-medium transition cursor-pointer"
                                        title="Add or view optional remark"
                                    >
                                        Note
                                    </button>
                                </div>
                            </div>

                            {{-- Collapsible Per-Student Remark Input --}}
                            <div x-show="row.showRemarks" x-cloak class="pt-1">
                                <input
                                    type="text"
                                    :name="`records[${idx}][remarks]`"
                                    x-model="row.remarks"
                                    :readonly="!editable"
                                    maxlength="255"
                                    placeholder="Optional note (e.g., arrived 10 mins late, medical slip verified)..."
                                    class="w-full min-h-[38px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3 py-1.5 text-xs text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none"
                                />
                            </div>
                        </div>
                    </template>
                </div>

                @if ($isEditableByTeacher)
                    {{-- Sticky Bottom Action & Audit Reason Bar --}}
                    <div class="sticky bottom-3 z-20 rounded-[var(--radius-card)] bg-surface-elevated/95 backdrop-blur-md border border-border-strong p-4 shadow-xl space-y-3">
                        @if ($isMarked)
                            <x-form.textarea
                                name="reason"
                                label="Edit Reason (Logged to Immutable Audit Trail)"
                                :rows="2"
                                :maxlength="500"
                                placeholder="Explain why attendance is being updated within the 24h window (min 5 characters)..."
                                required
                            />
                        @endif

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30 px-2.5 py-1 font-mono tabular-nums">
                                    Editable for {{ $remainingWindowLabel }}
                                </span>
                                <span x-show="changedCount > 0" class="text-amber-300 font-medium">
                                    <span x-text="changedCount" class="font-mono tabular-nums"></span> change(s) ready to save
                                </span>
                                <span x-show="counts.unmarked > 0" class="text-rose-300 font-medium">
                                    Mark remaining <span x-text="counts.unmarked" class="font-mono tabular-nums"></span> student(s) before saving
                                </span>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <x-ui.button :href="route('teacher.sections.show', $session->section)" variant="secondary">
                                    Cancel
                                </x-ui.button>
                                <x-ui.button
                                    type="submit"
                                    variant="primary"
                                    class="flex-1 sm:flex-initial"
                                    x-bind:disabled="!isComplete"
                                >
                                    {{ $isMarked ? 'Save Audited Changes' : 'Save Section Attendance' }}
                                </x-ui.button>
                            </div>
                        </div>
                    </div>
                @endif
            </form>
        @endif

        {{-- Recent Session Audit Trail --}}
        @if ($recentAudits->isNotEmpty())
            <x-ui.card title="Session Audit Trail" subtitle="Immutable ledger of attendance writes and edits for this session.">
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
                                {{ $audit->actor->name }} &middot; {{ $audit->created_at->format('M j, H:i') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
