<x-app-layout
    title="Request Leave"
    subtitle="Submit a dated leave application for one of your actively enrolled course sections."
    :breadcrumbs="[
        ['label' => 'Leave Requests', 'url' => route('student.leaves.index')],
        ['label' => 'New Request'],
    ]"
>
    <div class="max-w-2xl">
        @if ($enrollments->isEmpty())
            <x-ui.card>
                <x-ui.empty-state
                    title="No active course enrollments"
                    description="You must be actively enrolled in at least one course section before submitting a leave request."
                    icon="book"
                >
                    <x-ui.button :href="route('student.leaves.index')" variant="secondary">
                        Back to Leave History
                    </x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <x-ui.card
                title="Leave Application Details"
                :subtitle="'Approved leave counts favorably toward your 75.00% requirement (max ' . $maxSpanDays . ' calendar days per request).'"
            >
                <form
                    method="POST"
                    action="{{ route('student.leaves.store') }}"
                    class="space-y-5"
                    novalidate
                    x-data="{
                        minDate: @js($minDate),
                        fromDate: @js(old('from_date', $defaultDate)),
                        toDate: @js(old('to_date', $defaultDate)),
                        syncEndDate() {
                            if (this.fromDate && (!this.toDate || this.toDate < this.fromDate)) {
                                this.toDate = this.fromDate;
                            }
                        }
                    }"
                >
                    @csrf

                    <x-form.select name="section_id" label="Enrolled Course Section" required>
                        <option value="">Select course section</option>
                        @foreach ($enrollments as $enrollment)
                            <option value="{{ $enrollment->section_id }}" @selected((string) old('section_id') === (string) $enrollment->section_id)>
                                {{ $enrollment->section->course->code }} &middot; {{ $enrollment->section->name }} — {{ $enrollment->section->course->title }}
                                ({{ $enrollment->section->teacher?->name ?? 'Instructor TBA' }})
                            </option>
                        @endforeach
                    </x-form.select>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-form.date-input
                            name="from_date"
                            label="From Date"
                            :value="$defaultDate"
                            :min="$minDate"
                            :max="$maxDate"
                            x-model="fromDate"
                            @change="syncEndDate()"
                            hint="Up to 7 days back for medical excuses, or 60 days ahead."
                            required
                        />

                        <x-form.date-input
                            name="to_date"
                            label="To Date"
                            :value="$defaultDate"
                            x-model="toDate"
                            x-bind:min="fromDate || minDate"
                            :hint="'Must be on or after start date (max ' . $maxSpanDays . ' days).'"
                            required
                        />
                    </div>

                    <x-form.textarea
                        name="reason"
                        label="Leave Explanation"
                        :rows="4"
                        :maxlength="1000"
                        placeholder="Clearly explain the reason for your leave (minimum 10 characters — e.g., medical appointment, university representation, family emergency)..."
                        hint="Plain text only. Your section instructor will review this alongside your attendance standing."
                        required
                    />

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-border-subtle">
                        <x-ui.button :href="route('student.leaves.index')" variant="ghost">
                            Cancel
                        </x-ui.button>
                        <x-ui.button type="submit" variant="primary">
                            Submit Leave Request
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
