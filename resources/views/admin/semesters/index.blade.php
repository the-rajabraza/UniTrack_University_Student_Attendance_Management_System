<x-app-layout
    title="Semesters"
    subtitle="Configure academic terms, date ranges, and the single active default semester."
    :breadcrumbs="[['label' => 'Academic Setup'], ['label' => 'Semesters']]"
>
    <x-slot:actions>
        <x-ui.button :href="route('admin.semesters.create')" variant="primary">
            + Add Semester
        </x-ui.button>
    </x-slot:actions>

    <div class="space-y-5">
        <x-ui.card padding="p-4 sm:p-5">
            <form method="GET" action="{{ route('admin.semesters.index') }}" class="flex flex-wrap items-end gap-3.5">
                <div class="w-full sm:w-56">
                    <x-form.select name="status" label="Lifecycle Status">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected($filters['status'] === $statusOption->value)>
                                {{ $statusOption->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </div>
                <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                @if (array_filter($filters) !== [])
                    <x-ui.button :href="route('admin.semesters.index')" variant="secondary">Reset</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        @if ($semesters->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="No semesters configured" description="Add an academic semester to schedule course sections." icon="calendar">
                    <x-ui.button :href="route('admin.semesters.create')" variant="primary">Create Semester</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.data-table :paginator="$semesters">
                <x-slot:head>
                    <tr>
                        <th class="px-5 py-3.5">Code &amp; Term</th>
                        <th class="px-5 py-3.5">Date Range</th>
                        <th class="px-5 py-3.5">Sections</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @foreach ($semesters as $semester)
                    <tr class="hover:bg-surface-elevated/50 transition">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-ink-primary">{{ $semester->name }}</span>
                                @if ($semester->is_current)
                                    <x-ui.status-badge variant="brand" label="Current" />
                                @endif
                            </div>
                            <p class="text-xs font-mono text-brand-400 mt-0.5">{{ $semester->code }}</p>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs tabular-nums text-ink-secondary">
                            {{ $semester->start_date->format('Y-m-d') }} &rarr; {{ $semester->end_date->format('Y-m-d') }}
                        </td>
                        <td class="px-5 py-4 font-mono tabular-nums text-ink-primary">{{ $semester->sections_count }}</td>
                        <td class="px-5 py-4">
                            <x-ui.status-badge :enum="$semester->status" />
                        </td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <x-ui.button :href="route('admin.semesters.edit', $semester)" variant="secondary" size="sm">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.semesters.destroy', $semester) }}" onsubmit="return confirm('Delete semester {{ $semester->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="ghost" size="sm">Delete</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach

                <x-slot:mobile>
                    @foreach ($semesters as $semester)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-ink-primary">{{ $semester->name }}</p>
                                    <p class="text-xs font-mono text-brand-400">{{ $semester->code }}</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    @if ($semester->is_current)
                                        <x-ui.status-badge variant="brand" label="Current" />
                                    @endif
                                    <x-ui.status-badge :enum="$semester->status" />
                                </div>
                            </div>
                            <p class="text-xs font-mono text-ink-muted">{{ $semester->start_date->format('Y-m-d') }} &rarr; {{ $semester->end_date->format('Y-m-d') }} &middot; {{ $semester->sections_count }} sections</p>
                            <div class="flex items-center gap-2">
                                <x-ui.button :href="route('admin.semesters.edit', $semester)" variant="secondary" size="sm" class="flex-1">Edit</x-ui.button>
                                <form method="POST" action="{{ route('admin.semesters.destroy', $semester) }}" class="flex-1" onsubmit="return confirm('Delete semester {{ $semester->name }}?');">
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
