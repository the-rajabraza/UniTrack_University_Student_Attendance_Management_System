<x-app-layout
    title="Administrator Dashboard"
    :subtitle="'University-wide attendance oversight, shortage compliance, and audit telemetry' . ($currentSemester ? ' — ' . $currentSemester->name : '')"
    :breadcrumbs="[['label' => 'Overview'], ['label' => 'Dashboard']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.reports.shortages')" variant="secondary" size="sm">
            Shortage Watchlist
        </x-ui.button>
        <x-ui.button :href="route('admin.reports.index')" variant="primary" size="sm">
            Attendance Reports
        </x-ui.button>
    </x-slot:actions>

    @php
        $overall = $kpis['overall_summary'];
    @endphp

    <div class="space-y-6">
        {{-- University KPI Grid --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Overall Attendance"
                :value="$overall->formattedPercentage()"
                :subtext="$overall->creditedCount . ' credited of ' . $overall->totalSessions . ' records'"
                :accent="$overall->isShortage ? 'rose' : 'emerald'"
                icon="check"
            />
            <x-ui.stat-card
                label="Shortage Cases (<75%)"
                :value="(string) $kpis['shortage_cases']"
                subtext="Active enrollments below 75.00%"
                :accent="$kpis['shortage_cases'] > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
            <x-ui.stat-card
                label="Pending Leaves"
                :value="(string) $kpis['pending_leaves']"
                subtext="Awaiting teacher/admin decision"
                :accent="$kpis['pending_leaves'] > 0 ? 'amber' : 'sky'"
                icon="document"
            />
            <x-ui.stat-card
                label="Active Students"
                :value="(string) $kpis['active_students']"
                :subtext="$kpis['active_teachers'] . ' active teachers'"
                accent="brand"
                icon="users"
            />
            <x-ui.stat-card
                label="Active Offerings"
                :value="(string) $kpis['active_sections']"
                :subtext="$kpis['active_courses'] . ' catalog courses'"
                accent="sky"
                icon="layers"
            />
        </section>

        {{-- Primary Analytics Charts Row --}}
        <section class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            <x-ui.card
                class="xl:col-span-2"
                title="30-Day University Attendance Trend"
                subtitle="Daily credited attendance rate across marked sessions with 75% compliance guideline."
            >
                @if ($charts['trend']['labels'] === [])
                    <x-ui.empty-state title="No recent session trend data" description="Trend points populate automatically as class sessions are marked." icon="chart" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="admin-trend" aria-label="30-day university attendance trend chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="admin-trend">@json($charts['trend'])</script>
                @endif
            </x-ui.card>

            <x-ui.card
                title="Status Breakdown"
                subtitle="Proportional distribution across all marked records."
            >
                @if ($overall->totalSessions === 0)
                    <x-ui.empty-state title="No attendance recorded yet" description="Record class sessions to inspect status proportions." icon="chart" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="admin-distribution" aria-label="Attendance status breakdown chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="admin-distribution">@json($charts['distribution'])</script>
                @endif
            </x-ui.card>
        </section>

        {{-- Department Comparison + Top Shortage Sections --}}
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <x-ui.card
                title="Department Attendance Comparison"
                subtitle="Average credited attendance by active academic department."
            >
                @if ($charts['departments']['labels'] === [])
                    <x-ui.empty-state title="No active departments" description="Add academic departments and sections to compare averages." icon="building" />
                @else
                    <div class="relative w-full h-64 sm:h-72">
                        <canvas data-unitrack-chart="admin-departments" aria-label="Department attendance comparison bar chart"></canvas>
                    </div>
                    <script type="application/json" data-chart-payload="admin-departments">@json($charts['departments'])</script>
                @endif
            </x-ui.card>

            <x-ui.card
                title="Top Shortage Sections Watchlist"
                subtitle="Active sections ranked by number of students currently below 75.00%."
            >
                <x-slot:actions>
                    <x-ui.button :href="route('admin.reports.shortages')" variant="ghost" size="sm">
                        View All &rarr;
                    </x-ui.button>
                </x-slot:actions>

                @if ($topShortageSections === [])
                    <x-ui.empty-state title="No active section data yet" description="Enroll students and mark sessions to monitor section standings." icon="layers" />
                @else
                    <div class="divide-y divide-border-subtle">
                        @foreach ($topShortageSections as $sec)
                            <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.sections.show', $sec['section_id']) }}" class="text-sm font-semibold text-ink-primary hover:text-brand-400 transition truncate block">
                                        {{ $sec['course_code'] }} &middot; {{ $sec['section_name'] }}
                                    </a>
                                    <p class="text-xs text-ink-muted truncate">
                                        {{ $sec['teacher_name'] }} &middot; {{ $sec['active_students'] }} active student(s)
                                    </p>
                                </div>
                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span class="font-mono text-xs tabular-nums text-ink-secondary">
                                        {{ $sec['avg_percentage'] !== null ? number_format($sec['avg_percentage'], 1) . '%' : '—' }}
                                    </span>
                                    @if ($sec['shortage_count'] > 0)
                                        <x-ui.status-badge variant="shortage" :label="$sec['shortage_count'] . ' Short'" />
                                    @else
                                        <x-ui.status-badge variant="emerald" label="0 Short" />
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </section>

        {{-- Recent Immutable Audit Activity Feed --}}
        <x-ui.card
            title="Recent Attendance Audit Activity"
            subtitle="Latest immutable ledger entries across initial markings, 24h edits, leave syncs, and overrides."
        >
            <x-slot:actions>
                <x-ui.button :href="route('admin.audits.index')" variant="ghost" size="sm">
                    Open Full Audit Ledger &rarr;
                </x-ui.button>
            </x-slot:actions>

            @if ($recentAudits === [])
                <x-ui.empty-state title="No audit activity yet" description="Attendance creations, edits, leave syncs, and overrides will appear here." icon="shield" />
            @else
                <div class="divide-y divide-border-subtle text-sm">
                    @foreach ($recentAudits as $audit)
                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :enum="$audit->action" />
                                <span class="font-medium text-ink-primary">{{ $audit->attendance->student->name }}</span>
                                <span class="font-mono text-xs text-brand-400">{{ $audit->attendance->student->roll_number }}</span>
                                <span class="text-xs text-ink-muted">
                                    {{ $audit->attendance->classSession->section->course->code }} ·
                                    @if ($audit->old_status)
                                        {{ $audit->old_status->label() }} &rarr;
                                    @endif
                                    <strong class="text-ink-primary">{{ $audit->new_status->label() }}</strong>
                                </span>
                            </div>
                            <span class="text-xs font-mono tabular-nums text-ink-muted whitespace-nowrap">
                                {{ $audit->actor->name }} &middot; {{ $audit->created_at->format('M j, H:i') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>

    @push('scripts')
        @vite(['resources/js/charts.js'])
    @endpush
</x-app-layout>
