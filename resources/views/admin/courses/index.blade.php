<x-app-layout
    title="Courses"
    subtitle="Manage the university course catalog, department ownership, and strict credit hours (1–6)."
    :breadcrumbs="[['label' => 'Academic Setup'], ['label' => 'Courses']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.courses.create')" variant="primary">
            + Add Course
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-5">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.courses.index') }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,13rem),1fr))] gap-3.5 items-end">
                <x-form.text-input name="search" label="Search" :value="$filters['search']" placeholder="Course code or title..." />

                <x-form.select name="department_id" label="Department">
                    <option value="">All Departments</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}" @selected((string) $filters['department_id'] === (string) $department->id)>
                            {{ $department->code }} — {{ $department->name }}
                        </option>
                    @endforeach
                </x-form.select>

                <x-form.select name="status" label="Status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </x-form.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if (array_filter($filters) !== [])
                        <x-ui.button :href="route('admin.courses.index')" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @if ($courses->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="No courses found" description="Create courses under active departments to schedule semester sections." icon="book">
                    <x-ui.button :href="route('admin.courses.create')" variant="primary">Create Course</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$courses">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Course</th>
                        <th class="px-5 py-3.5">Department</th>
                        <th class="px-5 py-3.5">Credit Hours</th>
                        <th class="px-5 py-3.5">Sections</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($courses as $course)
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-ink-primary">{{ $course->title }}</p>
                            <p class="text-xs font-mono text-brand-400 mt-0.5">{{ $course->code }}</p>
                        </td>
                        <td class="px-5 py-4 text-sm text-ink-secondary">{{ $course->department->code }}</td>
                        <td class="px-5 py-4 font-mono tabular-nums text-ink-primary">{{ $course->credit_hours }} CH</td>
                        <td class="px-5 py-4 font-mono tabular-nums text-ink-primary">{{ $course->sections_count }}</td>
                        <td class="px-5 py-4">
                            <x-ui.status-badge :variant="$course->is_active ? 'emerald' : 'slate'" :label="$course->is_active ? 'Active' : 'Inactive'" />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <x-ui.button :href="route('admin.courses.edit', $course)" variant="secondary" size="sm">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" onsubmit="return confirm('Delete course {{ $course->code }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($courses as $course)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono text-xs font-semibold text-brand-400">{{ $course->code }}</span>
                                    <p class="font-semibold text-ink-primary">{{ $course->title }}</p>
                                </div>
                                <x-ui.status-badge :variant="$course->is_active ? 'emerald' : 'slate'" :label="$course->is_active ? 'Active' : 'Inactive'" />
                            </div>
                            <p class="text-xs text-ink-muted tabular-nums">{{ $course->department->code }} &middot; {{ $course->credit_hours }} Credit Hours &middot; {{ $course->sections_count }} sections</p>
                            <div class="flex items-center gap-2">
                                <x-ui.button :href="route('admin.courses.edit', $course)" variant="secondary" size="sm" class="flex-1">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" class="flex-1" onsubmit="return confirm('Delete course {{ $course->code }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" size="sm" class="w-full">Delete</x-ui.button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </x-slot:mobile>
            </x-ui.data-table>
        @endif
    </div>
</x-app-layout>
