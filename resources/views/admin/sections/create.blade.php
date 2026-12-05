<x-app-layout
    title="Add Section"
    subtitle="Instantiate a course section for a semester and assign an active Teacher."
    :breadcrumbs="[['label' => 'Sections', 'url' => route('admin.sections.index')], ['label' => 'Add Section']]"
>
    <div class="max-w-2xl">
        <x-ui.card title="Section Configuration">
            <form method="POST" action="{{ route('admin.sections.store') }}" class="space-y-4" novalidate>
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select name="course_id" label="Course" required>
                        <option value="">Select course</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id') === (string) $course->id)>
                                {{ $course->code }} — {{ $course->title }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select name="semester_id" label="Semester" required>
                        <option value="">Select semester</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) old('semester_id', $semester->is_current ? $semester->id : '') === (string) $semester->id)>
                                {{ $semester->name }} ({{ $semester->code }})
                            </option>
                        @endforeach
                    </x-form.select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form.code-input name="name" label="Section Name" mode="code" :maxlength="30" placeholder="BSE-6A" required />
                    <x-form.text-input name="room" label="Room / Lab" optionalTag="(Optional)" maxlength="50" placeholder="Lab-302" />
                    <x-form.numeric-input name="capacity" label="Seat Capacity" :value="45" :min="1" :max="500" :maxlength="3" hint="Digits only (1–500)" required />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select name="teacher_id" label="Assigned Instructor" optionalTag="(Active Teachers)">
                        <option value="">Unassigned</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }} ({{ $teacher->employee_id }})
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.text-input name="schedule_summary" label="Schedule Slot" optionalTag="(Optional)" maxlength="120" placeholder="Mon / Wed 10:00 - 11:30" />
                </div>

                <div class="flex items-center gap-2.5">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', true)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-secondary">Section is active</label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.sections.index')" variant="secondary">Cancel</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Create Section</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
