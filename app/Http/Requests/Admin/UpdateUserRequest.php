<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Sanitizes and strictly validates Admin user edits and optional password resets.
 */
final class UpdateUserRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $role = $this->sanitizePlainText($this->input('role'));

        $this->merge([
            'role' => is_string($role) ? mb_strtolower($role) : $role,
            'name' => $this->sanitizePlainText($this->input('name')),
            'email' => $this->sanitizeEmail($this->input('email')),
            'roll_number' => $this->sanitizeCode($this->input('roll_number')),
            'employee_id' => $this->sanitizeCode($this->input('employee_id')),
            'phone' => $this->sanitizePhone($this->input('phone')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');
        $targetId = $targetUser?->id;
        $isStudent = $this->input('role') === UserRole::Student->value;

        return [
            'role' => ['required', Rule::enum(UserRole::class)],
            'name' => ['required', 'string', 'min:2', 'max:120', "regex:/^[\p{L}\s.'-]+$/u"],
            'department_id' => [
                Rule::requiredIf(in_array($this->input('role'), [UserRole::Student->value, UserRole::Teacher->value], true)),
                'nullable',
                'integer',
                'regex:/^\d+$/',
                Rule::exists('departments', 'id'),
            ],
            'roll_number' => $isStudent
                ? ['required', 'string', 'size:11', 'regex:' . User::STUDENT_ID_REGEX, Rule::unique(User::class, 'roll_number')->ignore($targetId)]
                : ['nullable'],
            'employee_id' => ! $isStudent
                ? ['required', 'string', 'min:4', 'max:32', 'regex:/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', Rule::unique(User::class, 'employee_id')->ignore($targetId)]
                : ['nullable'],
            'email' => ['nullable', 'string', 'lowercase', 'email:rfc', 'max:191', Rule::unique(User::class, 'email')->ignore($targetId)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Full name may only contain letters, spaces, periods, hyphens, and apostrophes.',
            'roll_number.size' => 'Student ID must match the exact 11-character format CSC-24S-050.',
            'roll_number.regex' => 'Student ID must match format CSC-24S-050 (3 capital letters, dash, batch letter+numbers, dash, 3 digits).',
            'employee_id.regex' => 'Employee ID may only contain uppercase letters, digits, and hyphens (e.g. FAC-1005).',
            'phone.regex' => 'Phone number must contain 10 to 15 digits with an optional leading +.',
        ];
    }
}
