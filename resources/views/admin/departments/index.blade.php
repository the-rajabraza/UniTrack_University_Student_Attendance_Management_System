<x-app-layout
    title="Departments"
    subtitle="Manage academic departments that own courses, faculty, and students."
    :breadcrumbs="[['label' => 'Academic Setup'], ['label' => 'Departments']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.departments.create')" variant="primary">
            + Add Department
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-5">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.departments.index') }}" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,14rem),1fr))] gap-3.5 items-end">
                <x-form.text-input name="search" label="Search" :value="$filters['search']" placeholder="Code or department name..." />

                <x-form.select name="status" label="Status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected($filters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                </x-form.select>

                <div class="flex items-center gap-2">
                    <x-ui.button type="submit" variant="primary" class="flex-1">Filter</x-ui.button>
                    @if (array_filter($filters) !== [])
                        <x-ui.button :href="route('admin.departments.index')" variant="secondary">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        @if ($departments->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="No departments found" description="Create your first academic department to start cataloging courses." icon="building">
                    <x-ui.button :href="route('admin.departments.create')" variant="primary">Create Department</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$departments">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Code</th>
                        <th class="px-5 py-3.5">Department Name</th>
                        <th class="px-5 py-3.5">Courses</th>
                        <th class="px-5 py-3.5">Members</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($departments as $department)
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4 font-mono font-semibold text-brand-400">{{ $department->code }}</td>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-ink-primary">{{ $department->name }}</p>
                            @if ($department->description)
                                <p class="text-xs text-ink-muted line-clamp-1 mt-0.5">{{ $department->description }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-mono tabular-nums text-ink-primary">{{ $department->courses_count }}</td>
                        <td class="px-5 py-4 font-mono tabular-nums text-ink-primary">{{ $department->users_count }}</td>
                        <td class="px-5 py-4">
                            <x-ui.status-badge :variant="$department->is_active ? 'emerald' : 'slate'" :label="$department->is_active ? 'Active' : 'Inactive'" />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <x-ui.button :href="route('admin.departments.edit', $department)" variant="secondary" size="sm">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" onsubmit="return confirm('Delete department {{ $department->code }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($departments as $department)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono text-xs font-semibold text-brand-400">{{ $department->code }}</span>
                                    <p class="font-semibold text-ink-primary">{{ $department->name }}</p>
                                </div>
                                <x-ui.status-badge :variant="$department->is_active ? 'emerald' : 'slate'" :label="$department->is_active ? 'Active' : 'Inactive'" />
                            </div>
                            <p class="text-xs text-ink-muted tabular-nums">{{ $department->courses_count }} courses &middot; {{ $department->users_count }} users</p>
                            <div class="flex items-center gap-2">
                                <x-ui.button :href="route('admin.departments.edit', $department)" variant="secondary" size="sm" class="flex-1">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.departments.destroy', $department) }}" class="flex-1" onsubmit="return confirm('Delete department {{ $department->code }}?');">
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
