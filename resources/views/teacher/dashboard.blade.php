<x-app-layout
    title="Teacher Dashboard"
    :subtitle="'Assigned section standings, sub-60s attendance shortcuts, and pending student leave reviews' . ($currentSemester ? ' — ' . $currentSemester->name : '')"
    :breadcrumbs="[['label' => 'Overview'], ['label' => 'Dashboard']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('teacher.leaves.index', ['status' => 'pending'])" variant="secondary" size="sm">
            Leave Queue ({{ $kpis['pending_leaves'] }})
        </x-ui.button>
        <x-ui.button :href="route('teacher.sections.index')" variant="primary" size="sm">
            My Sections
        </x-ui.button>
    </x-slot:actions>

    @php
        $overall = $kpis['overall_summary'];
    @endphp

    <div class="space-y-6">
        {{-- Teacher KPI Grid --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13.5rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Assigned Sections"
                :value="(string) $kpis['assigned_sections']"
                :subtext="$kpis['enrolled_students'] . ' active students enrolled'"
                accent="brand"
                icon="layers"
            />
            <x-ui.stat-card
                label="Sessions Held"
                :value="(string) $kpis['sessions_held']"
                subtext="Marked lectures this semester"
                accent="sky"
                icon="calendar"
            />
            <x-ui.stat-card
                label="Average Attendance"
                :value="$overall->formattedPercentage()"
                :subtext="$overall->creditedCount . ' credited of ' . $overall->totalSessions . ' records'"
                :accent="$overall->isShortage ? 'rose' : 'emerald'"
                icon="check"
            />
            <x-ui.stat-card
                label="Pending Leaves"
                :value="(string) $kpis['pending_leaves']"
                subtext="Requests awaiting your review"
                :accent="$kpis['pending_leaves'] > 0 ? 'amber' : 'emerald'"
                icon="document"
            />
            <x-ui.stat-card
                label="Students Below 75%"
                :value="(string) $kpis['shortage_students']"
                subtext="At-risk across your sections"
                :accent="$kpis['shortage_students'] > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
        </section>

        {{-- Quick-Action Assigned Section Cards --}}
        <x-ui.card title="Quick Mark Attendance" subtitle="Start a new lecture session and mark your class in under 60 seconds.">
            @if ($assignedSections->isEmpty())
                <x-ui.empty-state title="No sections assigned yet" description="Active sections assigned to you will appear here for one-click attendance marking." icon="layers" />
            @else
                <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,18rem),1fr))] gap-4">
                    @foreach ($assignedSections as $section)
                        <div class="rounded-[var(--radius-control)] bg-surface border border-border-subtle p-4 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-semibold text-brand-400">{{ $section->course->code }} &middot; {{ $section->name }}</span>
                                    <span class="text-xs font-mono text-ink-muted">{{ (int) $section->active_enrollments_count }} students</span>
                                </div>
                                <p class="mt-1 text-sm font-semibold text-ink-primary truncate">{{ $section->course->title }}</p>
                                <p class="text-xs text-ink-muted mt-0.5">{{ $section->room ?? 'Room TBA' }} @if($section->schedule_summary) &middot; {{ $section->schedule_summary }} @endif</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.button :href="route('teacher.sections.sessions.create', $section)" variant="primary" size="sm" class="flex-1">
                                    + Mark Today
                                </x-ui.button>
                                <x-ui.button :href="route('teacher.sections.show', $section)" variant="secondary" size="sm">
                                    Timeline
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        {{-- Teacher Analytics Charts --}}
        <section class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <x-ui.card
                class="xl:col-span-2"
                title="Section-by-Section Attendance Average"
                subtitle="Credited attendance percentage per assigned section vs 75% threshold."
            >
                @if ($charts['sections']['labels'] === [])
                    <x-ui.empty-state title="No section data yet" description="Attendance averages will display once sessions are marked." icon="chart" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="teacher-sections" aria-label="Section attendance average bar chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="teacher-sections">@json($charts['sections'])</script>
                @endif
            </x-ui.card>

            <x-ui.card
                title="Status Distribution"
                subtitle="Present, Late, Leave, and Absent share in your classes."
            >
                @if ($overall->totalSessions === 0)
                    <x-ui.empty-state title="No attendance recorded yet" description="Mark your first session to visualize status proportions." icon="chart" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="teacher-distribution" aria-label="Teacher class attendance distribution chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="teacher-distribution">@json($charts['distribution'])</script>
                @endif
            </x-ui.card>
        </section>

        {{-- Recent Sessions & At-Risk Students --}}
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <x-ui.card title="Recent Class Sessions" subtitle="Latest lectures with live 24-hour teacher edit-window status.">
                @if ($recentSessions->isEmpty())
                    <x-ui.empty-state title="No sessions scheduled yet" description="Use Mark Today above to record your first class." icon="calendar" />
                @else
                    <div class="divide-y divide-border-subtle">
                        @foreach ($recentSessions as $session)
                            @php
                                $editable = $session->isWithinEditWindow();
                            @endphp
                            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-primary truncate">
                                        {{ $session->section->course->code }} &middot; {{ $session->section->name }}
                                    </p>
                                    <p class="text-xs font-mono tabular-nums text-ink-muted">
                                        {{ $session->session_date->format('D, M j, Y') }} ({{ substr((string) $session->start_time, 0, 5) }})
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if ($session->is_locked)
                                        <x-ui.status-badge variant="rose" label="Locked" />
                                    @elseif ($editable)
                                        <x-ui.status-badge variant="emerald" label="24h Open" />
                                    @else
                                        <x-ui.status-badge variant="slate" label="Closed" />
                                    @endif
                                    <x-ui.button :href="route('teacher.sessions.attendance.edit', $session)" variant="ghost" size="sm">
                                        {{ $editable ? 'Edit' : 'View' }}
                                    </x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="At-Risk Students (< 75.00%)" subtitle="Students in your sections currently needing attendance recovery.">
                <x-slot:actions>
                    <x-ui.button :href="route('teacher.reports.shortages')" variant="ghost" size="sm">
                        Full Watchlist &rarr;
                    </x-ui.button>
                </x-slot:actions>

                @if ($atRiskStudents === [])
                    <x-ui.empty-state title="Zero shortage alerts" description="All active students in your sections are currently at or above 75.00%." icon="check" />
                @else
                    <div class="divide-y divide-border-subtle">
                        @foreach ($atRiskStudents as $item)
                            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-primary truncate">{{ $item['student_name'] }}</p>
                                    <p class="text-xs font-mono text-brand-400 truncate">
                                        {{ $item['roll_number'] }} &middot; {{ $item['course_code'] }} ({{ $item['section_name'] }})
                                    </p>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-mono font-bold tabular-nums text-rose-300">
                                        {{ $item['summary']->formattedPercentage() }}
                                    </p>
                                    <p class="text-[11px] text-ink-muted">
                                        Needs {{ $item['summary']->classesNeededToRecover }} class(es)
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </section>
    </div>

    @push('scripts')
        @vite(['resources/js/charts.js'])
    @endpush
</x-app-layout>
