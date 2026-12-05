<x-app-layout
    title="Edit Section"
    subtitle="Update section teacher assignment, room, capacity, or active status."
    :breadcrumbs="[['label' => 'Sections', 'url' => route('admin.sections.index')], ['label' => $section->name]]"
>
    <div class="max-w-2xl">
        <x-ui.card :title="$section->course->code . ' · ' . $section->name" :subtitle="$section->semester->name">
            <form method="POST" action="{{ route('admin.sections.update', $section) }}" class="space-y-4" novalidate>
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select name="course_id" label="Course" required>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id', $section->course_id) === (string) $course->id)>
                                {{ $course->code }} — {{ $course->title }}
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.select name="semester_id" label="Semester" required>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) old('semester_id', $section->semester_id) === (string) $semester->id)>
                                {{ $semester->name }} ({{ $semester->code }})
                            </option>
                        @endforeach
                    </x-form.select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <x-form.code-input name="name" label="Section Name" mode="code" :maxlength="30" :value="$section->name" required />
                    <x-form.text-input name="room" label="Room / Lab" optionalTag="(Optional)" maxlength="50" :value="$section->room" />
                    @php
                        $activeEnrolled = (int) $section->active_enrollments_count;
                        $minCapacity = max(1, $activeEnrolled);
                    @endphp
                    <x-form.numeric-input
                        name="capacity"
                        label="Seat Capacity"
                        :value="$section->capacity"
                        :min="$minCapacity"
                        :max="500"
                        :maxlength="3"
                        :hint="$activeEnrolled > 0 ? 'Min ' . $minCapacity . '–500 (' . $activeEnrolled . ' active enrolled)' : 'Digits only (1–500)'"
                        required
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.select name="teacher_id" label="Assigned Instructor" optionalTag="(Active Teachers)">
                        <option value="">Unassigned</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id', $section->teacher_id) === (string) $teacher->id)>
                                {{ $teacher->name }} ({{ $teacher->employee_id }})
                            </option>
                        @endforeach
                    </x-form.select>

                    <x-form.text-input name="schedule_summary" label="Schedule Slot" optionalTag="(Optional)" maxlength="120" :value="$section->schedule_summary" />
                </div>

                <div class="flex items-center gap-2.5">
                    <input type="hidden" name="is_active" value="0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $section->is_active)) class="h-4 w-4 rounded border-border-strong bg-surface-input text-brand-600 focus:ring-brand-500" />
                    <label for="is_active" class="text-sm text-ink-secondary">Section is active</label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('admin.sections.show', $section)" variant="ghost">View Roster</x-ui.button>
                    <div class="flex items-center gap-2.5">
                        <x-ui.button :href="route('admin.sections.index')" variant="secondary">Cancel</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Save Changes</x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
