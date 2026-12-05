<x-app-layout
    title="Edit Department"
    subtitle="Update department metadata or active status."
    :breadcrumbs="[['label' => 'Departments', 'url' => route('admin.departments.index')], ['label' => $department->code]]"
>
    <div class="max-w-2xl">
        <x-ui.card :title="$department->code . ' — ' . $department->name">
            <form method="POST" action="{{ route('admin.departments.update', $department) }}" class="space-y-4" novalidate>
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form.code-input name="code" label="Dept Code" mode="alphaCode" :maxlength="16" :value="$department->code" required />
                    <div class="sm:col-span-2">
                        <x-form.text-input name="name" label="Department Name" maxlength="120" :value="$department->name" required />
                    </div>
                </div>

                <x-form.textarea name="description" label="Description" optionalTag="(Optional)" :value="$department->description" :maxlength="1000" />

                <div class="flex items-center gap-2.5">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $department->is_active)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-secondary">Department is active</label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.departments.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Save Changes</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
