<x-app-layout
    title="Sections"
    subtitle="Schedule course offerings per semester, assign active teachers, and manage student rosters."
    :breadcrumbs="[['label' => 'Academic Setup'], ['label' => 'Sections']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.sections.create')" variant="primary">
            + Add Section
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-5">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.sections.index') }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,12rem),1fr))] gap-3.5 items-end">
                <x-form.text-input name="search" label="Search" :value="$filters['search']" placeholder="Section, room, or course..." />

                <x-form.select name="semester_id" label="Semester">
                    <option value="">All Semesters</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected((string) $filters['semester_id'] === (string) $semester->id)>
                            {{ $semester->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="department_id" label="Department">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) $filters['department_id'] === (string) $department->id)>
                            {{ $department->code }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="teacher_id" label="Instructor">
                    <option value="">All Teachers</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) $filters['teacher_id'] === (string) $teacher->id)>
                            {{ $teacher->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if (array_filter($filters) !== [])
                        <x-ui.button :href="route('admin.sections.index')" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @if ($sections->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="No sections found" description="Create a course section for the active semester and assign a teacher." icon="layers">
                    <x-ui.button :href="route('admin.sections.create')" variant="primary">Create Section</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$sections">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Course &amp; Section</th>
                        <th class="px-5 py-3.5">Semester</th>
                        <th class="px-5 py-3.5">Instructor</th>
                        <th class="px-5 py-3.5">Seat Occupancy</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($sections as $section)
                    @php
                        $enrolled = (int) $section->active_enrollments_count;
                        $capacity = max(1, (int) $section->capacity);
                        $occupancyPct = min(100, (int) round(($enrolled / $capacity) * 100));
                    @endphp
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4">
                            <a href="{{ route('admin.sections.show', $section) }}" class="font-semibold text-ink-primary hover:text-brand-400 transition">
                                {{ $section->course->code }} &middot; {{ $section->name }}
                            </a>
                            <p class="text-xs text-ink-muted mt-0.5">{{ $section->course->title }} @if($section->room) &middot; {{ $section->room }} @endif</p>
                        </td>
                        <td class="px-5 py-4 text-sm text-ink-secondary">{{ $section->semester->name }}</td>
                        <td class="px-5 py-4">
                            @if ($section->teacher)
                                <p class="text-sm text-ink-primary">{{ $section->teacher->name }}</p>
                                <p class="text-[11px] font-mono text-ink-muted">{{ $section->teacher->employee_id }}</p>
                            @else
                                <x-ui.status-badge variant="amber" label="Unassigned" />
                            @endif
                        </td>
                        <td class="px-5 py-4 min-w-[150px]">
                            <div class="flex items-center justify-between text-xs font-mono tabular-nums mb-1">
                                <span class="text-ink-primary">{{ $enrolled }} / {{ $section->capacity }}</span>
                                <span class="text-ink-muted">{{ $occupancyPct }}%</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-surface-input overflow-hidden">
                                <div class="h-full rounded-full {{ $occupancyPct >= 95 ? 'bg-amber-500' : 'bg-brand-500' }}" style="width: {{ $occupancyPct }}%;"></div>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <x-ui.status-badge :variant="$section->is_active ? 'emerald' : 'slate'" :label="$section->is_active ? 'Active' : 'Inactive'" />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <x-ui.button :href="route('admin.sections.show', $section)" variant="primary" size="sm">Roster</x-ui.button>
                                <x-ui.button :href="route('admin.sections.edit', $section)" variant="secondary" size="sm">Edit</x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($sections as $section)
                        @php
                            $enrolled = (int) $section->active_enrollments_count;
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $section->course->code }} &middot; {{ $section->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ $section->course->title }}</p>
                                </div>
                                <x-ui.status-badge :variant="$section->is_active ? 'emerald' : 'slate'" :label="$section->is_active ? 'Active' : 'Inactive'" />
                            </div>
                            <p class="text-xs text-ink-muted">
                                {{ $section->semester->name }} &middot; {{ $section->teacher?->name ?? 'Unassigned' }} &middot; <span class="font-mono text-ink-secondary">{{ $enrolled }}/{{ $section->capacity }} seats</span>
                            </p>
                            <div class="flex items-center gap-2">
                                <x-ui.button :href="route('admin.sections.show', $section)" variant="primary" size="sm" class="flex-1">Manage Roster</x-ui.button>
                                <x-ui.button :href="route('admin.sections.edit', $section)" variant="secondary" size="sm" class="flex-1">Edit</x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
