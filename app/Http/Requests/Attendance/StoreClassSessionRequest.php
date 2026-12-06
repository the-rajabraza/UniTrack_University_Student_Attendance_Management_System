<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\ClassSession;
use App\Models\Section;
use App\Repositories\Contracts\ClassSessionRepositoryInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Sanitizes and validates new ClassSession scheduling payloads.
 */
final class StoreClassSessionRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        /** @var Section|null $section */
        $section = $this->route('section');
        $user = $this->user();

        if ($user === null || $section === null) {
            return false;
        }

        return $user->can('create', [ClassSession::class, $section]);
    }

    protected function prepareForValidation(): void
    {
        $startTime = is_string($this->input('start_time')) ? substr(trim($this->input('start_time')), 0, 5) : $this->input('start_time');
        $endTime = is_string($this->input('end_time')) ? substr(trim($this->input('end_time')), 0, 5) : $this->input('end_time');

        $this->merge([
            'session_date' => is_string($this->input('session_date')) ? trim($this->input('session_date')) : $this->input('session_date'),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'topic' => $this->sanitizePlainText($this->input('topic')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Section|null $section */
        $section = $this->route('section');
        $section?->loadMissing('semester');

        $dateRules = ['required', 'date_format:Y-m-d'];

        if ($section?->semester !== null) {
            $dateRules[] = 'after_or_equal:' . $section->semester->start_date->toDateString();
            $dateRules[] = 'before_or_equal:' . $section->semester->end_date->toDateString();
        }

        return [
            'session_date' => $dateRules,
            'start_time' => [
                'required',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail) use ($section): void {
                    if ($section === null || ! is_string($value) || ! is_string($this->input('session_date'))) {
                        return;
                    }

                    $date = $this->input('session_date');
                    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! preg_match('/^\d{2}:\d{2}$/', $value)) {
                        return;
                    }

                    $exists = app(ClassSessionRepositoryInterface::class)->existsSlotCollision(
                        $section->id,
                        $date,
                        $value,
                    );

                    if ($exists) {
                        $fail('A class session already exists for this section on the selected date and start time.');
                    }
                },
            ],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'topic' => ['nullable', 'string', 'max:180'],
            'save_mode' => ['nullable', 'string', 'in:mark_now,schedule_only'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var Section|null $section */
        $section = $this->route('section');
        $semesterLabel = $section?->semester !== null
            ? sprintf(
                '%s (%s to %s)',
                $section->semester->name,
                $section->semester->start_date->toDateString(),
                $section->semester->end_date->toDateString(),
            )
            : 'the active semester';

        return [
            'session_date.date_format' => 'Session date must follow the YYYY-MM-DD format.',
            'session_date.after_or_equal' => sprintf('Session date must fall within %s.', $semesterLabel),
            'session_date.before_or_equal' => sprintf('Session date must fall within %s.', $semesterLabel),
            'start_time.date_format' => 'Start time must use 24-hour HH:MM format.',
            'end_time.date_format' => 'End time must use 24-hour HH:MM format.',
            'end_time.after' => 'End time must be strictly after the session start time.',
        ];
    }
}
