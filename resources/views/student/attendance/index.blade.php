<x-app-layout
    title="My Attendance"
    subtitle="Track your real-time course attendance standing, 75.00% threshold safety buffer, and lecture history."
    :breadcrumbs="[['label' => 'My Academics'], ['label' => 'My Attendance']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('student.reports.export.csv')" variant="secondary" size="sm">
            Export CSV
        </x-ui.button>
        <x-ui.button :href="route('student.reports.export.pdf')" variant="primary" size="sm">
            Export PDF
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        {{-- Student Overall KPI Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Enrolled Courses"
                :value="(string) $enrollments->count()"
                subtext="Active course enrollments"
                accent="brand"
                icon="book"
            />
            <x-ui.stat-card
                label="Overall Attendance"
                :value="$overallSummary->formattedPercentage()"
                :subtext="$overallSummary->creditedCount . ' credited of ' . $overallSummary->totalSessions . ' marked sessions'"
                :accent="$overallSummary->isShortage ? 'rose' : 'emerald'"
                icon="check"
            />
            <x-ui.stat-card
                label="Shortage Alerts (<75%)"
                :value="(string) $shortageCoursesCount"
                :subtext="$shortageCoursesCount > 0 ? 'Immediate attendance recovery needed' : 'All enrolled courses in good standing'"
                :accent="$shortageCoursesCount > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
        </section>

        @if ($shortageCoursesCount > 0)
            <x-ui.alert variant="danger" title="Attendance Shortage Warning (< 75.00%)">
                You are currently below the university 75.00% attendance requirement in {{ $shortageCoursesCount }} course(s). Review the recovery hints below to return to good standing.
            </x-ui.alert>
        @endif

        @if ($enrollments->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No active course enrollments"
                    description="You are not currently enrolled in any active course sections. Contact your department Administrator if a course is missing."
                    icon="book"
                />
            </x-ui.card>
        @else
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,22rem),1fr))] gap-5">
                @foreach ($enrollments as $enrollment)
                    @php
                        $section = $enrollment->section;
                        $summary = $summaries[$section->id] ?? null;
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
                                        <a href="{{ route('student.attendance.show', $section) }}" class="hover:text-brand-400 transition">
                                            {{ $section->course->title }}
                                        </a>
                                    </h3>
                                    <p class="text-xs text-ink-muted mt-0.5">
                                        {{ $section->semester->name }} &middot; {{ $section->teacher?->name ?? 'Instructor TBA' }}
                                    </p>
                                </div>

                                @if ($summary && $summary->isShortage)
                                    <x-ui.status-badge variant="shortage" label="Shortage" />
                                @elseif ($summary && $summary->totalSessions > 0)
                                    <x-ui.status-badge variant="emerald" label="Good Standing" />
                                @else
                                    <x-ui.status-badge variant="slate" label="No Sessions" />
                                @endif
                            </div>

                            <x-ui.progress-bar :percentage="$summary?->percentage" />

                            {{-- Status Breakdown Pills --}}
                            <div class="grid grid-cols-4 gap-2 text-center font-mono text-xs tabular-nums">
                                <div class="rounded-lg bg-emerald-500/10 border border-emerald-500/20 py-2">
                                    <p class="text-[10px] uppercase text-emerald-300/80">Present</p>
                                    <p class="font-semibold text-emerald-300 mt-0.5">{{ $summary?->presentCount ?? 0 }}</p>
                                </div>
                                <div class="rounded-lg bg-amber-500/10 border border-amber-500/20 py-2">
                                    <p class="text-[10px] uppercase text-amber-300/80">Late</p>
                                    <p class="font-semibold text-amber-300 mt-0.5">{{ $summary?->lateCount ?? 0 }}</p>
                                </div>
                                <div class="rounded-lg bg-sky-500/10 border border-sky-500/20 py-2">
                                    <p class="text-[10px] uppercase text-sky-300/80">Leave</p>
                                    <p class="font-semibold text-sky-300 mt-0.5">{{ $summary?->leaveCount ?? 0 }}</p>
                                </div>
                                <div class="rounded-lg bg-rose-500/10 border border-rose-500/20 py-2">
                                    <p class="text-[10px] uppercase text-rose-300/80">Absent</p>
                                    <p class="font-semibold text-rose-300 mt-0.5">{{ $summary?->absentCount ?? 0 }}</p>
                                </div>
                            </div>

                            {{-- Recovery or Buffer Guidance --}}
                            <div class="rounded-[var(--radius-control)] bg-surface-elevated/60 border border-border-subtle px-3.5 py-2.5 text-xs">
                                @if (! $summary || $summary->totalSessions === 0)
                                    <span class="text-ink-muted">No attendance sessions have been marked yet for this section.</span>
                                @elseif ($summary->isShortage)
                                    <span class="text-rose-300 font-medium">
                                        Attend next <strong class="font-mono tabular-nums">{{ $summary->classesNeededToRecover }}</strong> consecutive class(es) to reach 75.00%.
                                    </span>
                                @else
                                    <span class="text-emerald-300">
                                        Safe absence buffer: <strong class="font-mono tabular-nums">{{ $summary->safeAbsenceBuffer }}</strong> class(es) before dropping below 75.00%.
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-5 pt-4 border-t border-border-subtle">
                            <x-ui.button :href="route('student.attendance.show', $section)" variant="secondary" size="sm" class="w-full">
                                View Lecture-by-Lecture History
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
