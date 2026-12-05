<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\Department;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and validates Department update payloads.
 */
final class UpdateDepartmentRequest extends FormRequest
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
            'name' => $this->sanitizePlainText($this->input('name')),
            'description' => $this->sanitizePlainText($this->input('description'), false),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Department|null $department */
        $department = $this->route('department');
        $departmentId = $department?->id;

        return [
            'code' => ['required', 'string', 'min:2', 'max:16', 'regex:/^[A-Z0-9]+$/', Rule::unique(Department::class, 'code')->ignore($departmentId)],
            'name' => ['required', 'string', 'min:3', 'max:120', Rule::unique(Department::class, 'name')->ignore($departmentId)],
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
            'code.regex' => 'Department code must contain only uppercase letters and digits (e.g. CSC, SEN).',
        ];
    }
}
