<x-app-layout
    title="Edit Class Session"
    :subtitle="$section->course->code . ' · ' . $section->name . ' — ' . $session->session_date->format('M j, Y')"
    :breadcrumbs="[
        ['label' => 'My Sections', 'url' => route('teacher.sections.index')],
        ['label' => $section->course->code . ' · ' . $section->name, 'url' => route('teacher.sections.show', $section)],
        ['label' => 'Edit Session'],
    ]"
>
    <div class="max-w-2xl">
        <x-ui.card
            title="Update Session Slot &amp; Topic"
            :subtitle="'Valid semester dates: ' . $minDate . ' to ' . $maxDate"
        >
            <form method="POST" action="{{ route('teacher.sessions.update', $session) }}" class="space-y-5" novalidate>
                @csrf
                @method('PUT')

                <x-form.date-input
                    name="session_date"
                    label="Session Date"
                    :value="$session->session_date->toDateString()"
                    :min="$minDate"
                    :max="$maxDate"
                    required
                />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-form.time-input
                        name="start_time"
                        label="Start Time"
                        :value="substr((string) $session->start_time, 0, 5)"
                        required
                    />

                    <x-form.time-input
                        name="end_time"
                        label="End Time"
                        :value="substr((string) $session->end_time, 0, 5)"
                        required
                    />
                </div>

                <x-form.text-input
                    name="topic"
                    label="Lecture / Lab Topic"
                    optionalTag="(Optional)"
                    maxlength="180"
                    :value="$session->topic"
                />

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border-subtle">
                    <x-ui.button :href="route('teacher.sections.show', $section)" variant="secondary">
                        Cancel
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Save Session Changes
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
