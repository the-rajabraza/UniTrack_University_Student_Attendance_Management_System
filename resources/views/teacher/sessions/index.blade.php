<x-app-layout
    title="My Sections"
    subtitle="Manage lecture sessions and record bulk attendance for your assigned course sections."
    :breadcrumbs="[['label' => 'Teaching & Attendance'], ['label' => 'My Sections']]"
>
    <div class="space-y-6">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('teacher.sections.index') }}" class="flex flex-wrap items-end gap-3.5">
                <div class="w-full sm:w-72">
                    <x-form.select name="semester_id" label="Academic Semester">
                        <option value="">All Assigned Semesters</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) $selectedSemesterId === (string) $semester->id)>
                                {{ $semester->name }} ({{ $semester->code }}) {{ $semester->is_current ? '· Current' : '' }}
                            </option>
                        @endforeach
                    </x-form.select>
                </div>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary">Apply Filter</x-ui.button>
                    @if ($selectedSemesterId !== null)
                        <x-ui.button :href="route('teacher.sections.index')" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @if ($sections->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No assigned sections found"
                    description="You do not currently have active course sections assigned in the selected semester. Contact an Administrator if an assignment is missing."
                    icon="layers"
                />
            </x-ui.card>
        @else
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,21rem),1fr))] gap-5">
                @foreach ($sections as $section)
                    @php
                        $activeStudents = (int) $section->active_enrollments_count;
                        $totalSessions = (int) $section->class_sessions_count;
                        $markedSessions = (int) $section->marked_sessions_count;
                        $unmarkedSessions = max(0, $totalSessions - $markedSessions);
                    @endphp
                    <x-ui.card class="flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs font-semibold text-brand-400 bg-brand-tint px-2.5 py-0.5 rounded-full ring-1 ring-brand-500/30">
                                            {{ $section->course->code }}
                                        </span>
                                        <span class="font-mono text-xs text-ink-muted">Section {{ $section->name }}</span>
                                    </div>
                                    <h3 class="mt-2 text-lg font-semibold text-ink-primary leading-snug">
                                        <a href="{{ route('teacher.sections.show', $section) }}" class="hover:text-brand-400 transition">
                                            {{ $section->course->title }}
                                        </a>
                                    </h3>
                                    <p class="text-xs text-ink-muted mt-0.5">
                                        {{ $section->semester->name }} &middot; {{ $section->course->department->code }} ({{ $section->course->credit_hours }} Cr)
                                    </p>
                                </div>

                                @if ($unmarkedSessions > 0)
                                    <x-ui.status-badge variant="amber" :label="$unmarkedSessions . ' Unmarked'" />
                                @else
                                    <x-ui.status-badge variant="emerald" label="Up to Date" />
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-3 rounded-[var(--radius-control)] bg-surface-elevated/60 border border-border-subtle p-3">
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-ink-muted">Active Roster</p>
                                    <p class="mt-0.5 text-base font-mono font-semibold tabular-nums text-ink-primary">
                                        {{ $activeStudents }} <span class="text-xs font-normal text-ink-muted">/ {{ $section->capacity }}</span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] uppercase tracking-wider text-ink-muted">Marked Sessions</p>
                                    <p class="mt-0.5 text-base font-mono font-semibold tabular-nums text-ink-primary">
                                        {{ $markedSessions }} <span class="text-xs font-normal text-ink-muted">/ {{ $totalSessions }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="text-xs text-ink-secondary flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span><strong class="text-ink-muted font-medium">Room:</strong> {{ $section->room ?? 'TBA' }}</span>
                                @if ($section->schedule_summary)
                                    <span>&middot;</span>
                                    <span>{{ $section->schedule_summary }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-border-subtle flex flex-wrap items-center gap-2.5">
                            <x-ui.button :href="route('teacher.sections.sessions.create', $section)" variant="primary" size="sm" class="flex-1">
                                + New Session &amp; Mark
                            </x-ui.button>
                            <x-ui.button :href="route('teacher.sections.show', $section)" variant="secondary" size="sm" class="flex-1">
                                Session Timeline
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
