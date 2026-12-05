<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\Section;
use App\Models\User;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and strictly validates Section update payloads.
 */
final class UpdateSectionRequest extends FormRequest
{
    use SanitizesInput;

    private ?int $cachedActiveEnrollmentsCount = null;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->sanitizeCode($this->input('name')),
            'room' => $this->sanitizePlainText($this->input('room')),
            'schedule_summary' => $this->sanitizePlainText($this->input('schedule_summary')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Section|null $section */
        $section = $this->route('section');
        $sectionId = $section?->id;
        $minCapacity = max(1, $this->activeEnrollmentsCount());

        return [
            'course_id' => ['required', 'integer', 'regex:/^\d+$/', Rule::exists('courses', 'id')],
            'semester_id' => ['required', 'integer', 'regex:/^\d+$/', Rule::exists('semesters', 'id')],
            'teacher_id' => [
                'nullable',
                'integer',
                'regex:/^\d+$/',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $isValidTeacher = User::query()
                        ->active()
                        ->withRole(UserRole::Teacher)
                        ->whereKey((int) $value)
                        ->exists();

                    if (! $isValidTeacher) {
                        $fail('The assigned instructor must be an active user with the Teacher role.');
                    }
                },
            ],
            'name' => [
                'required',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9\s-]+$/',
                Rule::unique(Section::class, 'name')
                    ->where('course_id', $this->input('course_id'))
                    ->where('semester_id', $this->input('semester_id'))
                    ->ignore($sectionId),
            ],
            'room' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\s-]+$/'],
            'capacity' => ['required', 'integer', 'regex:/^\d+$/', 'min:' . $minCapacity, 'max:500'],
            'schedule_summary' => ['nullable', 'string', 'max:120'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $activeCount = $this->activeEnrollmentsCount();

        return [
            'name.unique' => 'A section with this name already exists for the selected course and semester.',
            'capacity.integer' => 'Section capacity must be a whole number between 1 and 500.',
            'capacity.regex' => 'Section capacity must contain digits only.',
            'capacity.min' => $activeCount > 0
                ? sprintf('Section capacity cannot be lower than the %d currently active enrolled student(s).', $activeCount)
                : 'Section capacity must be at least 1.',
        ];
    }

    /**
     * Resolve and memoize the active enrollment count for the section being updated.
     */
    private function activeEnrollmentsCount(): int
    {
        if ($this->cachedActiveEnrollmentsCount !== null) {
            return $this->cachedActiveEnrollmentsCount;
        }

        /** @var Section|null $section */
        $section = $this->route('section');

        return $this->cachedActiveEnrollmentsCount = $section !== null
            ? app(EnrollmentRepositoryInterface::class)->countActiveForSection($section->id)
            : 0;
    }
}
