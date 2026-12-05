<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and strictly validates Course catalog update payloads.
 */
final class UpdateCourseRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->sanitizeCode($this->input('code')),
            'title' => $this->sanitizePlainText($this->input('title')),
            'description' => $this->sanitizePlainText($this->input('description'), false),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Course|null $course */
        $course = $this->route('course');
        $courseId = $course?->id;

        return [
            'department_id' => ['required', 'integer', 'regex:/^\d+$/', Rule::exists('departments', 'id')],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{2,6}-?[0-9]{2,4}[A-Z]?$/', Rule::unique(Course::class, 'code')->ignore($courseId)],
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'credit_hours' => ['required', 'integer', 'regex:/^\d+$/', 'min:1', 'max:6'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Course code must follow academic format such as SEN-304 or CSC-205.',
            'credit_hours.integer' => 'Credit hours must be a whole number between 1 and 6.',
            'credit_hours.regex' => 'Credit hours must contain digits only (1 to 6).',
        ];
    }
}
