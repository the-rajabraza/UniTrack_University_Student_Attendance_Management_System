<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates single or bulk Student enrollment submissions on a Section.
 */
final class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Normalize optional single `student_id` submission into canonical `student_ids` array.
        if (! $this->has('student_ids') && $this->filled('student_id')) {
            $this->merge([
                'student_ids' => [$this->input('student_id')],
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1', 'max:200'],
            'student_ids.*' => [
                'required',
                'integer',
                'regex:/^\d+$/',
                static function (string $attribute, mixed $value, \Closure $fail): void {
                    $isActiveStudent = User::query()
                        ->active()
                        ->withRole(UserRole::Student)
                        ->whereKey((int) $value)
                        ->exists();

                    if (! $isActiveStudent) {
                        $fail('Selected user must be an active Student account.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_ids.required' => 'Please select at least one student to enroll.',
            'student_ids.min' => 'Please select at least one student to enroll.',
        ];
    }
}
