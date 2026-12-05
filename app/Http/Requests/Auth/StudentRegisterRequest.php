<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Sanitizes and strictly validates public Student self-registration payloads.
 *
 * Security invariant: role fields are never accepted here; `StudentRegistrationService`
 * unconditionally assigns `UserRole::Student` server-side.
 */
final class StudentRegisterRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->sanitizePlainText($this->input('name')),
            'roll_number' => $this->sanitizeCode($this->input('roll_number')),
            'email' => $this->sanitizeEmail($this->input('email')),
            'phone' => $this->sanitizePhone($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                "regex:/^[\p{L}\s.'-]+$/u",
            ],
            'roll_number' => [
                'required',
                'string',
                'size:11',
                'regex:' . User::STUDENT_ID_REGEX,
                Rule::unique(User::class, 'roll_number'),
            ],
            'department_id' => [
                'required',
                'integer',
                'regex:/^\d+$/',
                Rule::exists('departments', 'id')->where('is_active', true),
            ],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email:rfc',
                'max:191',
                Rule::unique(User::class, 'email'),
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^\+?[0-9]{10,15}$/',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ];
    }

    /**
     * Clear, actionable validation errors guiding students on exact input formats.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Full name may only contain letters, spaces, periods, hyphens, and apostrophes.',
            'roll_number.size' => 'Student ID must follow the exact 11-character format like CSC-24S-050.',
            'roll_number.regex' => 'Student ID must match format CSC-24S-050 (3 capital letters, dash, batch letter+numbers, dash, 3 digits).',
            'roll_number.unique' => 'This Student ID is already registered in UniTrack.',
            'department_id.exists' => 'Please select a valid active academic department.',
            'phone.regex' => 'Phone number must contain 10 to 15 digits with an optional leading +.',
        ];
    }
}
