<x-app-layout
    title="Add Semester"
    subtitle="Define a new academic semester and its inclusive calendar dates."
    :breadcrumbs="[['label' => 'Semesters', 'url' => route('admin.semesters.index')], ['label' => 'Add Semester']]"
>
    <div class="max-w-2xl">
        <x-ui.card title="Semester Details">
            <form method="POST" action="{{ route('admin.semesters.store') }}" class="space-y-4" x-data="{ startDate: @js(old('start_date', '')) }" novalidate>
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.code-input name="code" label="Semester Code" mode="code" :maxlength="20" placeholder="SPR-2027" hint="Uppercase letters, digits, hyphens" required />
                    <x-form.text-input name="name" label="Display Name" maxlength="80" placeholder="Spring 2027" required />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.date-input name="start_date" label="Start Date" x-model="startDate" required />
                    <x-form.date-input name="end_date" label="End Date" x-bind:min="startDate" required />
                </div>

                <x-form.select name="status" label="Lifecycle Status" required>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected(old('status', 'upcoming') === $statusOption->value)>
                            {{ $statusOption->label() }}
                        </option>
                    @endforeach
                </x-form.select>

                <div class="flex items-center gap-2.5 pt-1">
                    <input type="hidden" name="is_current" value="0">
                    <input id="is_current" name="is_current" type="checkbox" value="1" @checked((bool) old('is_current', false)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_current" class="text-sm text-ink-secondary">
                        Set as the current active semester (automatically clears previous current flag)
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.semesters.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Create Semester</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
