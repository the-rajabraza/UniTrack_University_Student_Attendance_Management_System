<x-app-layout
    :title="$pageTitle"
    :subtitle="$pageSubtitle"
    :breadcrumbs="[['label' => 'Reports', 'url' => route($indexRoute)], ['label' => 'Shortage Watchlist']]"
>
    @php
        $queryParams = $filter->toQueryParams();
    @endphp

    <x-slot:actions>
        <x-ui.button :href="route($csvExportRoute, $queryParams)" variant="secondary" size="sm">
            Export Watchlist CSV
        </x-ui.button>
        <x-ui.button :href="route($pdfExportRoute, $queryParams)" variant="primary" size="sm">
            Export Watchlist PDF
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-6">
        {{-- Shortage Alert Banner --}}
        @if ($metrics['shortage_count'] > 0)
            <x-ui.alert variant="danger" title="{{ $metrics['shortage_count'] }} Active Shortage Case(s) Below 75.00%">
                Students listed below currently fall strictly under the university 75.00% threshold across conducted sessions. Accounts with an email address automatically receive Email-only shortage notifications.
            </x-ui.alert>
        @endif

        {{-- Filter Bar --}}
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route($shortagesRoute) }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11.5rem),1fr))] gap-3.5 items-end">
                <x-form.text-input
                    name="search"
                    label="Search Student / Course"
                    :value="$filter->search"
                    placeholder="Name, CSC-24S-050..."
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
                                {{ $department->code }}
                            </option>
                        @endforeach
                    </x-form.select>
                @endif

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

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    <x-ui.button :href="route($shortagesRoute)" variant="secondary">Reset</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @if ($rows->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No shortage cases detected"
                    description="Zero active enrollments matching your filters are currently below the 75.00% attendance requirement."
                    icon="check"
                />
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$rows">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Student &amp; Alert Email</th>
                        <th class="px-5 py-3.5">Course &amp; Section</th>
                        <th class="px-5 py-3.5">Sessions</th>
                        <th class="px-5 py-3.5 min-w-[200px]">Standing (<75%)</th>
                        <th class="px-5 py-3.5">Recovery Target</th>
                    </tr>
                </x-slot:head>

                @foreach ($rows as $row)
                    <tr class="hover:bg-rose-500/5 transition">
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $row['student_name'] }}</p>
                            <p class="text-xs font-mono text-brand-400">{{ $row['roll_number'] }}</p>
                            <p class="text-[11px] text-ink-muted mt-0.5">
                                {{ filled($row['student_email']) ? $row['student_email'] : 'No email added (alerts skipped)' }}
                            </p>
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <p class="font-semibold text-ink-primary">{{ $row['course_code'] }} &middot; {{ $row['section_name'] }}</p>
                            <p class="text-xs text-ink-muted">{{ $row['teacher_name'] ?? 'Unassigned' }}</p>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs tabular-nums text-ink-secondary whitespace-nowrap">
                            {{ $row['credited_count'] }} / {{ $row['total'] }} credited
                            <p class="text-rose-300 mt-0.5">{{ $row['absent'] }} absent</p>
                        </td>
                        <td class="px-5 py-4 min-w-[200px]">
                            <x-ui.progress-bar :percentage="$row['percentage']" />
                        </td>
                        <td class="px-5 py-4 whitespace-nowrap">
                            <x-ui.status-badge variant="shortage" :label="'Attend next ' . $row['classes_needed_to_recover'] . ' class(es)'" />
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
                                <x-ui.status-badge variant="shortage" :label="'Needs ' . $row['classes_needed_to_recover']" />
                            </div>
                            <x-ui.progress-bar :percentage="$row['percentage']" />
                            <p class="text-[11px] text-ink-muted">
                                {{ $row['credited_count'] }}/{{ $row['total'] }} credited &middot; {{ filled($row['student_email']) ? $row['student_email'] : 'No email added' }}
                            </p>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
