<x-app-layout
    title="Edit Course"
    subtitle="Update course code, title, credit hours, or active catalog status."
    :breadcrumbs="[['label' => 'Courses', 'url' => route('admin.courses.index')], ['label' => $course->code]]"
>
    <div class="max-w-2xl">
        <x-ui.card :title="$course->code . ' — ' . $course->title">
            <form method="POST" action="{{ route('admin.courses.update', $course) }}" class="space-y-4" novalidate>
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select name="department_id" label="Department" required>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $course->department_id) === (string) $department->id)>
                                {{ $department->code }} — {{ $department->name }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.code-input name="code" label="Course Code" mode="code" :maxlength="20" :value="$course->code" required />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <x-form.text-input name="title" label="Course Title" maxlength="150" :value="$course->title" required />
                    </div>
                    <x-form.numeric-input name="credit_hours" label="Credit Hours" :value="$course->credit_hours" :min="1" :max="6" :maxlength="1" hint="Digits only (1–6)" required />
                </div>

                <x-form.textarea name="description" label="Syllabus Overview" optionalTag="(Optional)" :value="$course->description" :maxlength="1000" />

                <div class="flex items-center gap-2.5">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $course->is_active)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-secondary">Course is active in catalog</label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.courses.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Save Changes</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
