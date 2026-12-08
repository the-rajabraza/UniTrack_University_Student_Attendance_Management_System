<x-app-layout
    title="Student Dashboard"
    subtitle="Your real-time attendance standing across enrolled courses, 75.00% compliance status, and leave tracker."
    :breadcrumbs="[['label' => 'Overview'], ['label' => 'Dashboard']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('student.reports.export.pdf')" variant="secondary" size="sm">
            Download PDF Summary
        </x-ui.button>
        <x-ui.button :href="route('student.leaves.create')" variant="primary" size="sm">
            + Request Leave
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        {{-- Prominent Shortage Warning Banner if Any Course < 75.00% --}}
        @if ($shortageCourses !== [])
            <x-ui.alert variant="danger" title="Action Needed: Attendance Below 75.00% in {{ count($shortageCourses) }} Course(s)">
                <ul class="mt-1.5 space-y-1 text-xs">
                    @foreach ($shortageCourses as $item)
                        <li>
                            <strong class="text-ink-primary">{{ $item['section']->course->code }} — {{ $item['section']->course->title }}</strong>:
                            currently <strong class="font-mono tabular-nums text-rose-200">{{ $item['summary']->formattedPercentage() }}</strong> —
                            attend the next <strong class="font-mono tabular-nums text-white">{{ $item['summary']->classesNeededToRecover }}</strong> consecutive class(es) to reach 75.00%.
                        </li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Student KPI Grid --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13.5rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Enrolled Courses"
                :value="(string) $enrollments->count()"
                subtext="Active semester sections"
                accent="brand"
                icon="book"
            />
            <x-ui.stat-card
                label="Overall Attendance"
                :value="$overallSummary->formattedPercentage()"
                :subtext="$overallSummary->creditedCount . ' credited of ' . $overallSummary->totalSessions . ' sessions'"
                :accent="$overallSummary->isShortage ? 'rose' : 'emerald'"
                icon="check"
            />
            <x-ui.stat-card
                label="Shortage Courses"
                :value="(string) $shortageCoursesCount"
                :subtext="$shortageCoursesCount > 0 ? 'Below 75.00% threshold' : 'All courses in good standing'"
                :accent="$shortageCoursesCount > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
            <x-ui.stat-card
                label="Leave Requests"
                :value="$leaveCounts['pending'] . ' Pending'"
                :subtext="$leaveCounts['approved'] . ' approved · ' . $leaveCounts['rejected'] . ' rejected'"
                accent="sky"
                icon="document"
            />
        </section>

        {{-- Course Attendance Bar Chart + Recent Lecture Timeline --}}
        <section class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <x-ui.card
                class="xl:col-span-2"
                title="Course-by-Course Attendance Standing"
                subtitle="Color-coded Emerald (>=80%), Amber (75–79.9%), Rose (<75%) against the 75% threshold line."
            >
                @if ($charts['courses']['labels'] === [])
                    <x-ui.empty-state title="No enrolled courses yet" description="Once an Administrator enrolls you into courses, your attendance chart appears here." icon="chart" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="student-courses" aria-label="Course attendance percentage bar chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="student-courses">@json($charts['courses'])</script>
                @endif
            </x-ui.card>

            <x-ui.card title="Recent Attendance Activity" subtitle="Latest marked lectures across your courses.">
                <x-slot:actions>
                    <x-ui.button :href="route('student.attendance.index')" variant="ghost" size="sm">
                        All Courses &rarr;
                    </x-ui.button>
                </x-slot:actions>

                @if ($recentActivity->isEmpty())
                    <x-ui.empty-state title="No marked sessions yet" description="Recent lecture records will appear once your instructors mark attendance." icon="calendar" />
                @else
                    <div class="divide-y divide-border-subtle">
                        @foreach ($recentActivity as $att)
                            <div class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink-primary truncate">
                                        {{ $att->classSession->section->course->code }} &middot; {{ $att->classSession->section->name }}
                                    </p>
                                    <p class="text-xs font-mono tabular-nums text-ink-muted">
                                        {{ $att->classSession->session_date->format('M j, Y') }} ({{ substr((string) $att->classSession->start_time, 0, 5) }})
                                    </p>
                                </div>
                                <x-ui.status-badge :enum="$att->status" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </section>

        {{-- Per-Course Standing Cards Grid --}}
        @if ($enrollments->isNotEmpty())
            <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,20rem),1fr))] gap-4">
                @foreach ($enrollments as $enrollment)
                    @php
                        $section = $enrollment->section;
                        $summary = $summaries[$section->id] ?? null;
                    @endphp
                    <x-ui.card class="flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-semibold text-brand-400">{{ $section->course->code }} &middot; {{ $section->name }}</p>
                                    <h3 class="mt-0.5 text-base font-semibold text-ink-primary truncate">{{ $section->course->title }}</h3>
                                </div>
                                @if ($summary && $summary->isShortage)
                                    <x-ui.status-badge variant="shortage" label="Shortage" />
                                @elseif ($summary && $summary->totalSessions > 0)
                                    <x-ui.status-badge variant="emerald" label="OK" />
                                @endif
                            </div>

                            <x-ui.progress-bar :percentage="$summary?->percentage" />

                            <div class="flex flex-wrap items-center gap-2 font-mono text-[11px] tabular-nums text-ink-muted">
                                <span class="text-emerald-300">P:{{ $summary?->presentCount ?? 0 }}</span>
                                <span class="text-amber-300">L:{{ $summary?->lateCount ?? 0 }}</span>
                                <span class="text-sky-300">LV:{{ $summary?->leaveCount ?? 0 }}</span>
                                <span class="text-rose-300">A:{{ $summary?->absentCount ?? 0 }}</span>
                            </div>
                        </div>

                        <x-ui.button :href="route('student.attendance.show', $section)" variant="secondary" size="sm" class="w-full">
                            View Lecture History
                        </x-ui.button>
                    </x-ui.card>
                @endforeach
            </section>
        @endif
    </div>

    @push('scripts')
        @vite(['resources/js/charts.js'])
    @endpush
</x-app-layout>
