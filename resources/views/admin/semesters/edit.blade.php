<x-app-layout
    title="Edit Semester"
    subtitle="Adjust semester dates, lifecycle status, or promote as current term."
    :breadcrumbs="[['label' => 'Semesters', 'url' => route('admin.semesters.index')], ['label' => $semester->name]]"
>
    <div class="max-w-2xl">
        <x-ui.card :title="$semester->name . ' (' . $semester->code . ')'">
            <form method="POST" action="{{ route('admin.semesters.update', $semester) }}" class="space-y-4" x-data="{ startDate: @js(old('start_date', $semester->start_date->format('Y-m-d'))) }" novalidate>
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.code-input name="code" label="Semester Code" mode="code" :maxlength="20" :value="$semester->code" required />
                    <x-form.text-input name="name" label="Display Name" maxlength="80" :value="$semester->name" required />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.date-input name="start_date" label="Start Date" :value="$semester->start_date->format('Y-m-d')" x-model="startDate" required />
                    <x-form.date-input name="end_date" label="End Date" :value="$semester->end_date->format('Y-m-d')" x-bind:min="startDate" required />
                </div>

                <x-form.select name="status" label="Lifecycle Status" required>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected(old('status', $semester->status->value) === $statusOption->value)>
                            {{ $statusOption->label() }}
                        </option>
                    @endforeach
                </x-form.select>

                <div class="flex items-center gap-2.5 pt-1">
                    <input type="hidden" name="is_current" value="0">
                    <input id="is_current" name="is_current" type="checkbox" value="1" @checked((bool) old('is_current', $semester->is_current)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_current" class="text-sm text-ink-secondary">
                        Set as the current active semester
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.semesters.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Save Changes</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
