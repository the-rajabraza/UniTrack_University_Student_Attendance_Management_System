<x-app-layout
    :title="$section->course->code . ' · ' . $section->name"
    :subtitle="$section->course->title . ' — ' . $section->semester->name"
    :breadcrumbs="[['label' => 'Sections', 'url' => route('admin.sections.index')], ['label' => $section->name]]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.sections.sessions.create', $section)" variant="primary" size="sm">
            + Schedule Session
        </x-ui.button>
        <x-ui.button :href="route('admin.sections.edit', $section)" variant="secondary" size="sm">
            Edit Section
        </x-ui.button>
        <form method="POST" action="{{ route('admin.sections.destroy', $section) }}" onsubmit="return confirm('Delete section {{ $section->name }}?');">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
        </form>
    </x-slot:actions>

    @php
        $activeCount = (int) $section->active_enrollments_count;
        $remainingSeats = max(0, (int) $section->capacity - $activeCount);
    @endphp

    <div class="space-y-6">
        {{-- Section Summary KPI Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Instructor"
                :value="$section->teacher?->name ?? 'Unassigned'"
                :subtext="$section->teacher?->employee_id ?? 'Assign a teacher via Edit Section'"
                accent="brand"
                icon="user"
            />
            <x-ui.stat-card
                label="Active Seats"
                :value="$activeCount . ' / ' . $section->capacity"
                :subtext="$remainingSeats . ' seat(s) available'"
                :accent="$remainingSeats === 0 ? 'rose' : 'emerald'"
                icon="users"
            />
            <x-ui.stat-card
                label="Room & Schedule"
                :value="$section->room ?? 'TBA'"
                :subtext="$section->schedule_summary ?? 'No schedule summary set'"
                accent="sky"
                icon="calendar"
            />
        </section>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            {{-- Enrolled Student Roster (2 columns on xl) --}}
            <div class="xl:col-span-2">
                @if ($roster->isEmpty())
                    <x-ui.card title="Enrolled Student Roster">
                        <x-ui.empty-state
                            title="No students enrolled yet"
                            description="Use the Bulk Enroll panel to assign students into this section."
                            icon="users"
                        />
                    </x-ui.card>
                @else
                    <x-ui.data-table>
                        <x-slot:head>
                            <tr>
                                <th class="px-5 py-3.5">Student &amp; ID</th>
                                <th class="px-5 py-3.5">Department</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Update Status</th>
                            </tr>
                        </x-slot:head>

                        @foreach ($roster as $enrollment)
                            <tr class="hover:bg-surface-elevated/50 transition">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-ink-primary">{{ $enrollment->student->name }}</p>
                                    <p class="text-xs font-mono text-brand-400">{{ $enrollment->student->roll_number }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-sm text-ink-secondary">
                                    {{ $enrollment->student->department?->code ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-ui.status-badge :enum="$enrollment->status" />
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <form method="POST" action="{{ route('admin.sections.enrollments.update-status', [$section, $enrollment]) }}" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select
                                            name="status"
                                            aria-label="Status for {{ $enrollment->student->name }}"
                                            class="min-h-[36px] rounded-lg bg-surface-input border border-border-strong px-2.5 py-1 text-xs text-ink-primary focus:border-border-accent focus:outline-none"
                                        >
                                            @foreach ($enrollmentStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($enrollment->status === $st)>
                                                    {{ $st->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <x-ui.button type="submit" variant="secondary" size="sm">Apply</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        <x-slot:mobile>
                            @foreach ($roster as $enrollment)
                                <div class="p-4 space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <p class="font-semibold text-ink-primary">{{ $enrollment->student->name }}</p>
                                            <p class="text-xs font-mono text-brand-400">{{ $enrollment->student->roll_number }}</p>
                                        </div>
                                        <x-ui.status-badge :enum="$enrollment->status" />
                                    </div>

                                    <form method="POST" action="{{ route('admin.sections.enrollments.update-status', [$section, $enrollment]) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="flex-1 min-h-[38px] rounded-lg bg-surface-input border border-border-strong px-3 py-1.5 text-xs text-ink-primary">
                                            @foreach ($enrollmentStatuses as $st)
                                                <option value="{{ $st->value }}" @selected($enrollment->status === $st)>{{ $st->label() }}</option>
                                            @endforeach
                                        </select>
                                        <x-ui.button type="submit" variant="secondary" size="sm">Apply</x-ui.button>
                                    </form>
                                </div>
                            @endforeach
                        </x-slot:mobile>
                    </x-ui.data-table>
                @endif
            </div>

            {{-- Bulk Enroll Students Interactive Panel --}}
            <x-ui.card
                title="Bulk Enroll Students"
                :subtitle="$remainingSeats . ' seat(s) remaining in ' . $section->name"
            >
                @if ($remainingSeats === 0)
                    <x-ui.alert variant="warning" title="Section Full">
                        This section has reached its maximum seat capacity ({{ $section->capacity }}). Increase capacity or drop an enrollment to add more students.
                    </x-ui.alert>
                @elseif ($availableStudents->isEmpty())
                    <x-ui.empty-state
                        title="All active students enrolled"
                        description="There are no remaining unenrolled active student accounts available."
                        icon="check"
                    />
                @else
                    <form
                        method="POST"
                        action="{{ route('admin.sections.enrollments.store', $section) }}"
                        class="space-y-4"
                        x-data="{
                            query: '',
                            selected: [],
                            students: @js($availableStudents->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'roll' => $s->roll_number, 'dept' => $s->department?->code ?? ''])->values()),
                            get filtered() {
                                const q = this.query.trim().toLowerCase();
                                if (!q) return this.students;
                                return this.students.filter(s =>
                                    s.name.toLowerCase().includes(q) ||
                                    (s.roll && s.roll.toLowerCase().includes(q)) ||
                                    s.dept.toLowerCase().includes(q)
                                );
                            },
                            selectAllVisible() {
                                const ids = this.filtered.map(s => String(s.id));
                                this.selected = Array.from(new Set([...this.selected, ...ids]));
                            },
                            clearSelection() {
                                this.selected = [];
                            }
                        }"
                    >
                        @csrf

                        <div>
                            <input
                                type="search"
                                x-model="query"
                                placeholder="Filter by name, CSC-24S-050, or dept..."
                                class="w-full min-h-[42px] rounded-[var(--radius-control)] bg-surface-input border border-border-strong px-3.5 py-2 text-sm text-ink-primary placeholder:text-ink-muted/70 focus:border-border-accent focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                            />
                        </div>

                        <div class="flex items-center justify-between text-xs text-ink-muted">
                            <span class="font-mono tabular-nums">Selected: <strong class="text-brand-400" x-text="selected.length"></strong></span>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="selectAllVisible()" class="text-brand-400 hover:text-brand-300 font-medium cursor-pointer">Select visible</button>
                                <span>&middot;</span>
                                <button type="button" @click="clearSelection()" class="text-ink-muted hover:text-ink-primary cursor-pointer">Clear</button>
                            </div>
                        </div>

                        <div class="max-h-80 overflow-y-auto divide-y divide-border-subtle rounded-[var(--radius-control)] border border-border-subtle bg-surface/60">
                            <template x-for="student in filtered" :key="student.id">
                                <label class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-surface-elevated/60 cursor-pointer transition">
                                    <input
                                        type="checkbox"
                                        name="student_ids[]"
                                        :value="student.id"
                                        x-model="selected"
                                        class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-medium text-ink-primary truncate" x-text="student.name"></p>
                                        <p class="text-xs font-mono text-brand-400 truncate" x-text="student.roll + (student.dept ? ' · ' + student.dept : '')"></p>
                                    </div>
                                </label>
                            </template>
                        </div>

                        <x-form.error name="student_ids" />

                        <x-ui.button type="submit" variant="primary" class="w-full" x-bind:disabled="selected.length === 0">
                            Enroll Selected Students
                        </x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        </div>

        {{-- Class Sessions, Lock Controls & Admin Attendance Override --}}
        <x-ui.card
            title="Class Sessions &amp; Attendance Controls"
            subtitle="Inspect scheduled lectures, lock/unlock teacher 24h edit windows, or perform an audited Administrator override."
        >
            @if ($sessions->isEmpty())
                <x-ui.empty-state
                    title="No class sessions scheduled yet"
                    description="Teachers assigned to this section (or Administrators) can schedule sessions to record attendance."
                    icon="calendar"
                >
                    <x-ui.button :href="route('admin.sections.sessions.create', $section)" variant="primary" size="sm">
                        + Schedule Session
                    </x-ui.button>
                </x-ui.empty-state>
            @else
                <div class="overflow-x-auto -mx-5 sm:-mx-6">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-y border-border-subtle bg-surface-elevated/60 text-xs uppercase tracking-wider text-ink-muted">
                                <th class="px-5 py-3">Date &amp; Slot</th>
                                <th class="px-5 py-3">Topic</th>
                                <th class="px-5 py-3">Headcount</th>
                                <th class="px-5 py-3">Window / Lock</th>
                                <th class="px-5 py-3 text-right">Admin Controls</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle text-sm">
                            @foreach ($sessions as $session)
                                @php
                                    $isMarked = $session->marked_at !== null;
                                @endphp
                                <tr class="hover:bg-surface-elevated/40 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-semibold text-ink-primary">{{ $session->session_date->format('D, M j, Y') }}</p>
                                        <p class="text-xs font-mono tabular-nums text-brand-400">
                                            {{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 text-ink-secondary max-w-xs truncate">
                                        {{ $session->topic ?: 'Lecture / Lab Session' }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        @if (! $isMarked)
                                            <x-ui.status-badge variant="amber" label="Unmarked" />
                                        @else
                                            <div class="flex flex-wrap items-center gap-1.5 font-mono text-xs tabular-nums">
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300">P {{ (int) $session->present_count }}</span>
                                                <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-300">A {{ (int) $session->absent_count }}</span>
                                                <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-300">L {{ (int) $session->late_count }}</span>
                                                <span class="px-2 py-0.5 rounded bg-sky-500/15 text-sky-300">LV {{ (int) $session->leave_count }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        @if ($session->is_locked)
                                            <x-ui.status-badge variant="rose" label="Locked" />
                                        @elseif ($session->isWithinEditWindow())
                                            <x-ui.status-badge variant="emerald" label="Teacher 24h Open" />
                                        @else
                                            <x-ui.status-badge variant="slate" label="24h Expired" />
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-ui.button :href="route('admin.sessions.attendance.edit', $session)" variant="primary" size="sm">
                                                {{ $isMarked ? 'Override Sheet' : 'Mark Sheet' }}
                                            </x-ui.button>

                                            <form method="POST" action="{{ route('admin.sessions.toggle-lock', $session) }}">
                                                @csrf
                                                @method('PATCH')
                                                <x-ui.button type="submit" variant="secondary" size="sm">
                                                    {{ $session->is_locked ? 'Unlock' : 'Lock' }}
                                                </x-ui.button>
                                            </form>

                                            @if (! $isMarked && (int) $session->attendances_count === 0)
                                                <form method="POST" action="{{ route('admin.sessions.destroy', $session) }}" onsubmit="return confirm('Delete this unmarked session?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
