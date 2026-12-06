<x-app-layout
    :title="$section->course->code . ' · ' . $section->name"
    :subtitle="$section->course->title . ' — ' . $section->semester->name"
    :breadcrumbs="[
        ['label' => 'My Sections', 'url' => route('teacher.sections.index')],
        ['label' => $section->course->code . ' · ' . $section->name],
    ]"
>
    <x-slot:actions>
        <x-ui.button :href="route('teacher.sections.sessions.create', $section)" variant="primary">
            + New Session &amp; Mark
        </x-ui.button>
    </x-slot:actions>

    @php
        $markedCount = $sessions->whereNotNull('marked_at')->count();
        $unmarkedCount = $sessions->whereNull('marked_at')->count();
        $shortageCount = collect($studentSummaries)->filter(fn ($summary) => $summary->isShortage)->count();
    @endphp

    <div class="space-y-6" x-data="{ tab: 'sessions' }">
        {{-- Section KPI Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13.5rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Active Students"
                :value="(string) $activeRoster->count()"
                :subtext="'Capacity: ' . $section->capacity . ' · ' . ($section->room ?? 'Room TBA')"
                accent="brand"
                icon="users"
            />
            <x-ui.stat-card
                label="Marked Sessions"
                :value="$markedCount . ' / ' . $sessions->count()"
                :subtext="$unmarkedCount > 0 ? $unmarkedCount . ' session(s) awaiting marking' : 'All scheduled sessions marked'"
                :accent="$unmarkedCount > 0 ? 'amber' : 'emerald'"
                icon="calendar"
            />
            <x-ui.stat-card
                label="Shortage Watch (<75%)"
                :value="(string) $shortageCount"
                :subtext="$shortageCount > 0 ? 'Students currently below 75.00%' : 'All active students >= 75.00%'"
                :accent="$shortageCount > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
        </section>

        {{-- View Mode Switcher --}}
        <div class="inline-flex rounded-[var(--radius-control)] bg-surface border border-border-subtle p-1 gap-1">
            <button
                type="button"
                @click="tab = 'sessions'"
                :class="tab === 'sessions' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-secondary hover:text-ink-primary'"
                class="min-h-[38px] px-4 py-1.5 rounded-lg text-sm font-medium transition cursor-pointer"
            >
                Session Timeline ({{ $sessions->count() }})
            </button>
            <button
                type="button"
                @click="tab = 'standing'"
                :class="tab === 'standing' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-secondary hover:text-ink-primary'"
                class="min-h-[38px] px-4 py-1.5 rounded-lg text-sm font-medium transition cursor-pointer"
            >
                Student Standing ({{ $activeRoster->count() }})
            </button>
        </div>

        {{-- Tab 1: Chronological Session Timeline --}}
        <div x-show="tab === 'sessions'">
            @if ($sessions->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="No class sessions scheduled yet"
                        description="Create your first lecture or lab session to start marking student attendance in under 60 seconds."
                        icon="calendar"
                    >
                        <x-ui.button :href="route('teacher.sections.sessions.create', $section)" variant="primary">
                            + Schedule First Session
                        </x-ui.button>
                    </x-ui.empty-state>
                </x-ui.card>
            @else
                <x-ui.data-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3.5">Date &amp; Slot</th>
                            <th class="px-5 py-3.5">Topic</th>
                            <th class="px-5 py-3.5">Headcount Summary</th>
                            <th class="px-5 py-3.5">Edit Window</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($sessions as $session)
                        @php
                            $isMarked = $session->marked_at !== null;
                            $editable = $session->isWithinEditWindow();
                            $expiresAt = $session->editWindowExpiresAt();
                            $remainingMinutes = $editable ? max(0, (int) now()->diffInMinutes($expiresAt, false)) : 0;
                            $remainingHoursLabel = sprintf('%dh %02dm', intdiv($remainingMinutes, 60), $remainingMinutes % 60);
                        @endphp
                        <tr class="hover:bg-surface-elevated/50 transition">
                            <td class="px-5 py-4 whitespace-nowrap">
                                <p class="font-semibold text-ink-primary">{{ $session->session_date->format('D, M j, Y') }}</p>
                                <p class="text-xs font-mono tabular-nums text-brand-400">
                                    {{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-sm text-ink-secondary max-w-xs">
                                <p class="truncate">{{ $session->topic ?: 'Lecture / Lab Session' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @if (! $isMarked)
                                    <x-ui.status-badge variant="amber" label="Unmarked" />
                                @else
                                    <div class="flex flex-wrap items-center gap-1.5 font-mono text-xs tabular-nums">
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/30">P {{ (int) $session->present_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/30">A {{ (int) $session->absent_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/30">L {{ (int) $session->late_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/30">LV {{ (int) $session->leave_count }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($session->is_locked)
                                    <x-ui.status-badge variant="rose" label="Locked by Admin" />
                                @elseif ($editable)
                                    <x-ui.status-badge variant="emerald" :label="'Open · ' . $remainingHoursLabel" />
                                @else
                                    <x-ui.status-badge variant="slate" label="24h Window Closed" />
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($editable && ! $isMarked)
                                        <x-ui.button :href="route('teacher.sessions.attendance.edit', $session)" variant="primary" size="sm">
                                            Mark Attendance
                                        </x-ui.button>
                                    @elseif ($editable && $isMarked)
                                        <x-ui.button :href="route('teacher.sessions.attendance.edit', $session)" variant="secondary" size="sm">
                                            Edit Sheet
                                        </x-ui.button>
                                    @else
                                        <x-ui.button :href="route('teacher.sessions.attendance.edit', $session)" variant="ghost" size="sm">
                                            View Sheet
                                        </x-ui.button>
                                    @endif

                                    @if (! $session->is_locked)
                                        <x-ui.button :href="route('teacher.sessions.edit', $session)" variant="ghost" size="sm">
                                            Slot
                                        </x-ui.button>
                                    @endif

                                    @if (! $isMarked && ! $session->is_locked && (int) $session->attendances_count === 0)
                                        <form method="POST" action="{{ route('teacher.sessions.destroy', $session) }}" onsubmit="return confirm('Delete this unmarked session?');">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($sessions as $session)
                            @php
                                $isMarked = $session->marked_at !== null;
                                $editable = $session->isWithinEditWindow();
                                $expiresAt = $session->editWindowExpiresAt();
                                $remainingMinutes = $editable ? max(0, (int) now()->diffInMinutes($expiresAt, false)) : 0;
                                $remainingHoursLabel = sprintf('%dh %02dm', intdiv($remainingMinutes, 60), $remainingMinutes % 60);
                            @endphp
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-ink-primary">{{ $session->session_date->format('D, M j, Y') }}</p>
                                        <p class="text-xs font-mono tabular-nums text-brand-400">
                                            {{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}
                                        </p>
                                    </div>
                                    @if ($session->is_locked)
                                        <x-ui.status-badge variant="rose" label="Locked" />
                                    @elseif ($editable)
                                        <x-ui.status-badge variant="emerald" :label="$remainingHoursLabel" />
                                    @else
                                        <x-ui.status-badge variant="slate" label="Closed" />
                                    @endif
                                </div>

                                <p class="text-xs text-ink-secondary">{{ $session->topic ?: 'Lecture / Lab Session' }}</p>

                                @if ($isMarked)
                                    <div class="flex flex-wrap items-center gap-1.5 font-mono text-xs tabular-nums">
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300">P {{ (int) $session->present_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300">A {{ (int) $session->absent_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-amber-500/15 text-amber-300">L {{ (int) $session->late_count }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-300">LV {{ (int) $session->leave_count }}</span>
                                    </div>
                                @else
                                    <x-ui.status-badge variant="amber" label="Unmarked" />
                                @endif

                                <div class="flex items-center gap-2 pt-1">
                                    <x-ui.button
                                        :href="route('teacher.sessions.attendance.edit', $session)"
                                        :variant="$editable && ! $isMarked ? 'primary' : 'secondary'"
                                        size="sm"
                                        class="flex-1"
                                    >
                                        {{ $editable ? ($isMarked ? 'Edit Attendance' : 'Mark Attendance') : 'View Sheet' }}
                                    </x-ui.button>
                                    @if (! $session->is_locked)
                                        <x-ui.button :href="route('teacher.sessions.edit', $session)" variant="ghost" size="sm">
                                            Edit Slot
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.data-table>
            @endif
        </div>

        {{-- Tab 2: Active Student Standing --}}
        <div x-show="tab === 'standing'" x-cloak>
            @if ($activeRoster->isEmpty())
                <x-ui.card>
                    <x-ui.empty-state
                        title="No active students enrolled"
                        description="Ask an Administrator to enroll students into this section."
                        icon="users"
                    />
                </x-ui.card>
            @else
                <x-ui.data-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3.5">Student &amp; ID</th>
                            <th class="px-5 py-3.5">Breakdown</th>
                            <th class="px-5 py-3.5 min-w-[210px]">Attendance Standing</th>
                            <th class="px-5 py-3.5">Guidance</th>
                        </tr>
                    </x-slot:head>

                    @foreach ($activeRoster as $enrollment)
                        @php
                            $summary = $studentSummaries[$enrollment->student_id] ?? null;
                        @endphp
                        <tr class="hover:bg-surface-elevated/50 transition">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-ink-primary">{{ $enrollment->student->name }}</p>
                                <p class="text-xs font-mono text-brand-400">{{ $enrollment->student->roll_number }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs tabular-nums text-ink-secondary">
                                @if ($summary && $summary->totalSessions > 0)
                                    P:{{ $summary->presentCount }} &middot; L:{{ $summary->lateCount }} &middot; LV:{{ $summary->leaveCount }} &middot; A:{{ $summary->absentCount }}
                                @else
                                    No marked sessions
                                @endif
                            </td>
                            <td class="px-5 py-4 min-w-[210px]">
                                <x-ui.progress-bar :percentage="$summary?->percentage" />
                            </td>
                            <td class="px-5 py-4 text-xs">
                                @if (! $summary || $summary->totalSessions === 0)
                                    <span class="text-ink-muted">—</span>
                                @elseif ($summary->isShortage)
                                    <span class="text-rose-300 font-medium">Needs {{ $summary->classesNeededToRecover }} consecutive class(es)</span>
                                @else
                                    <span class="text-emerald-300">Buffer: {{ $summary->safeAbsenceBuffer }} absence(s)</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    <x-slot:mobile>
                        @foreach ($activeRoster as $enrollment)
                            @php
                                $summary = $studentSummaries[$enrollment->student_id] ?? null;
                            @endphp
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="font-semibold text-ink-primary">{{ $enrollment->student->name }}</p>
                                        <p class="text-xs font-mono text-brand-400">{{ $enrollment->student->roll_number }}</p>
                                    </div>
                                    @if ($summary && $summary->isShortage)
                                        <x-ui.status-badge variant="shortage" label="Below 75%" />
                                    @endif
                                </div>
                                <x-ui.progress-bar :percentage="$summary?->percentage" />
                            </div>
                        @endforeach
                    </x-slot:mobile>
                </x-ui.data-table>
            @endif
        </div>
    </div>
</x-app-layout>
