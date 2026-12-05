<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and validates self-service profile updates (`name`, optional `email`, `phone`).
 *
 * Security invariant: strictly excludes `role_id`, `roll_number`, `employee_id`,
 * `department_id`, and `is_active` so users cannot alter identity or escalate privileges.
 */
final class ProfileUpdateRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->sanitizePlainText($this->input('name')),
            'email' => $this->sanitizeEmail($this->input('email')),
            'phone' => $this->sanitizePhone($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                "regex:/^[\p{L}\s.'-]+$/u",
            ],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email:rfc',
                'max:191',
                Rule::unique(User::class, 'email')->ignore($userId),
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Full name may only contain letters, spaces, periods, hyphens, and apostrophes.',
            'phone.regex' => 'Phone number must contain 10 to 15 digits with an optional leading +.',
        ];
    }
}
