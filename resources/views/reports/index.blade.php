<x-app-layout
    :title="$pageTitle"
    :subtitle="$pageSubtitle"
    :breadcrumbs="[['label' => 'Reports'], ['label' => 'Attendance Summary']]"
>
    @php
        $queryParams = $filter->toQueryParams();
    @endphp

    <x-slot:actions>
        <x-ui.button :href="route($csvExportRoute, $queryParams)" variant="secondary" size="sm">
            Export CSV
        </x-ui.button>
        <x-ui.button :href="route($pdfExportRoute, $queryParams)" variant="primary" size="sm">
            Export PDF
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        {{-- Report Summary Metrics Strip --}}
        <section class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13.5rem),1fr))] gap-4">
            <x-ui.stat-card
                label="Matched Enrollments"
                :value="(string) $metrics['total_records']"
                subtext="Active student-section rows"
                accent="brand"
                icon="users"
            />
            <x-ui.stat-card
                label="Average Standing"
                :value="$metrics['average_percentage'] !== null ? number_format($metrics['average_percentage'], 2) . '%' : '—'"
                subtext="Across rows with marked sessions"
                :accent="($metrics['average_percentage'] !== null && $metrics['average_percentage'] < 75.0) ? 'rose' : 'emerald'"
                icon="chart"
            />
            <x-ui.stat-card
                label="Good Standing (>=75%)"
                :value="(string) $metrics['good_standing_count']"
                subtext="Meeting minimum threshold"
                accent="emerald"
                icon="check"
            />
            <x-ui.stat-card
                label="Shortage Cases (<75%)"
                :value="(string) $metrics['shortage_count']"
                subtext="Require attendance recovery"
                :accent="$metrics['shortage_count'] > 0 ? 'rose' : 'emerald'"
                icon="alert"
            />
        </section>

        {{-- Multi-Criteria Filter Bar --}}
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route($indexRoute) }}" class="space-y-4">
                <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11.5rem),1fr))] gap-3.5 items-end">
                    <x-form.text-input
                        name="search"
                        label="Search Student / Course"
                        :value="$filter->search"
                        placeholder="Name, CSC-24S-050, SEN-304..."
                    />

                    <x-form.select name="semester_id" label="Semester">
                        <option value="">All Semesters</option>
                        @foreach ($catalogs['semesters'] as $semester)
                            <option value="{{ $semester->id }}" @selected($filter->semesterId === $semester->id)>
                                {{ $semester->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    @if ($showDepartmentFilter)
                        <x-form.select name="department_id" label="Department">
                            <option value="">All Departments</option>
                            @foreach ($catalogs['departments'] as $department)
                                <option value="{{ $department->id }}" @selected($filter->departmentId === $department->id)>
                                    {{ $department->code }} — {{ $department->name }}
                                </option>
                            @endforeach
                        </x-form.select>
                    @endif

                    <x-form.select name="course_id" label="Course">
                        <option value="">All Courses</option>
                        @foreach ($catalogs['courses'] as $course)
                            <option value="{{ $course->id }}" @selected($filter->courseId === $course->id)>
                                {{ $course->code }} — {{ $course->title }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select name="section_id" label="Section">
                        <option value="">All Sections</option>
                        @foreach ($catalogs['sections'] as $section)
                            <option value="{{ $section->id }}" @selected($filter->sectionId === $section->id)>
                                {{ $section->course->code }} &middot; {{ $section->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.date-input name="date_from" label="From Date" :value="$filter->dateFrom" />
                    <x-form.date-input name="date_to" label="To Date" :value="$filter->dateTo" />

                    <x-form.select name="sort_by" label="Sort By">
                        <option value="percentage" @selected($filter->sortBy === 'percentage')>Attendance %</option>
                        <option value="student_name" @selected($filter->sortBy === 'student_name')>Student Name</option>
                        <option value="roll_number" @selected($filter->sortBy === 'roll_number')>Student ID</option>
                        <option value="course_code" @selected($filter->sortBy === 'course_code')>Course Code</option>
                        <option value="absent_count" @selected($filter->sortBy === 'absent_count')>Absences</option>
                        <option value="total_sessions" @selected($filter->sortBy === 'total_sessions')>Total Sessions</option>
                    </x-form.select>

                    <x-form.select name="sort_dir" label="Direction">
                        <option value="asc" @selected($filter->sortDirection === 'asc')>Ascending</option>
                        <option value="desc" @selected($filter->sortDirection === 'desc')>Descending</option>
                    </x-form.select>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-border-subtle">
                    <label class="inline-flex items-center gap-2 text-sm text-ink-secondary cursor-pointer">
                        <input
                            type="checkbox"
                            name="shortage_only"
                            value="1"
                            @checked($filter->shortageOnly)
                            class="h-4 w-4 rounded border-border-strong bg-surface-input text-rose-500 focus:ring-rose-500"
                        />
                        <span>Show below 75.00% shortage cases only</span>
                    </label>

                    <div class="flex items-center gap-2">
                        <x-ui.button type="submit" variant="primary" size="sm">Apply Filters</x-ui.button>
                        @if ($queryParams !== [])
                            <x-ui.button :href="route($indexRoute)" variant="secondary" size="sm">Reset</x-ui.button>
                        @endif
                    </div>
                </div>
            </form>
        </x-ui.card>

        @if ($rows->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No attendance records match your filters"
                    description="Try clearing date bounds or broadening your course/section selection."
                    icon="chart"
                />
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$rows">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Student &amp; ID</th>
                        <th class="px-5 py-3.5">Course &amp; Section</th>
                        <th class="px-5 py-3.5">Breakdown</th>
                        <th class="px-5 py-3.5 min-w-[200px]">Standing</th>
                        <th class="px-5 py-3.5">Recovery / Buffer</th>
                    </tr>
                </x-slot:head>

                @foreach ($rows as $row)
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $row['student_name'] }}</p>
                            <p class="text-xs font-mono text-brand-400">{{ $row['roll_number'] }}</p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $row['course_code'] }} &middot; {{ $row['section_name'] }}</p>
                            <p class="text-xs text-ink-muted">{{ $row['semester_name'] }} &middot; {{ $row['teacher_name'] ?? 'Unassigned' }}</p>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs tabular-nums text-ink-secondary whitespace-nowrap">
                            @if ($row['total'] > 0)
                                P:{{ $row['present'] }} &middot; L:{{ $row['late'] }} &middot; LV:{{ $row['leave'] }} &middot; A:{{ $row['absent'] }}
                                <span class="text-ink-muted">({{ $row['total'] }})</span>
                            @else
                                <span class="text-ink-muted">0 sessions</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 min-w-[200px]">
                            <x-ui.progress-bar :percentage="$row['percentage']" />
                        </td>
                        <td class="px-5 py-4 text-xs whitespace-nowrap">
                            @if ($row['total'] === 0)
                                <span class="text-ink-muted">—</span>
                            @elseif ($row['is_shortage'])
                                <x-ui.status-badge variant="shortage" :label="'Needs ' . $row['classes_needed_to_recover'] . ' class(es)'" />
                            @else
                                <span class="text-emerald-300 font-mono">Buffer: {{ $row['safe_absence_buffer'] }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($rows as $row)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $row['student_name'] }}</p>
                                    <p class="text-xs font-mono text-brand-400">{{ $row['roll_number'] }} &middot; {{ $row['course_code'] }} ({{ $row['section_name'] }})</p>
                                </div>
                                @if ($row['is_shortage'])
                                    <x-ui.status-badge variant="shortage" label="Shortage" />
                                @endif
                            </div>
                            <x-ui.progress-bar :percentage="$row['percentage']" />
                            <p class="text-xs font-mono tabular-nums text-ink-muted">
                                P:{{ $row['present'] }} &middot; L:{{ $row['late'] }} &middot; LV:{{ $row['leave'] }} &middot; A:{{ $row['absent'] }}
                            </p>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
