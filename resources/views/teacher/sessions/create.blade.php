<x-app-layout
    title="Schedule Class Session"
    :subtitle="$section->course->code . ' · ' . $section->name . ' — ' . $section->course->title"
    :breadcrumbs="[
        ['label' => 'My Sections', 'url' => route('teacher.sections.index')],
        ['label' => $section->course->code . ' · ' . $section->name, 'url' => route('teacher.sections.show', $section)],
        ['label' => 'New Session'],
    ]"
>
    <div class="max-w-2xl">
        <x-ui.card
            title="New Lecture / Lab Session"
            :subtitle="'Valid semester dates: ' . $defaults['min_date'] . ' to ' . $defaults['max_date'] . ' (' . $section->semester->name . ')'"
        >
            <form method="POST" action="{{ route('teacher.sections.sessions.store', $section) }}" class="space-y-5" novalidate>
                @csrf

                <x-form.date-input
                    name="session_date"
                    label="Session Date"
                    :value="$defaults['session_date']"
                    :min="$defaults['min_date']"
                    :max="$defaults['max_date']"
                    hint="Approved student leaves overlapping this date will automatically pre-select Leave on the attendance sheet."
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.time-input
                        name="start_time"
                        label="Start Time"
                        :value="$defaults['start_time']"
                        hint="24-hour slot start (unique per date)"
                        required
                    />

                    <x-form.time-input
                        name="end_time"
                        label="End Time"
                        :value="$defaults['end_time']"
                        hint="Must be after start time"
                        required
                    />
                </div>

                <x-form.text-input
                    name="topic"
                    label="Lecture / Lab Topic"
                    optionalTag="(Optional)"
                    maxlength="180"
                    placeholder="e.g., MVC Service Layer, Repository Contracts & Pest Testing"
                />

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('teacher.sections.show', $section)" variant="ghost">
                        Cancel
                    </x-ui.button>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-ui.button type="submit" name="save_mode" value="schedule_only" variant="secondary">
                            Schedule Only
                        </x-ui.button>
                        <x-ui.button type="submit" name="save_mode" value="mark_now" variant="primary">
                            Create &amp; Mark Attendance Now
                        </x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
