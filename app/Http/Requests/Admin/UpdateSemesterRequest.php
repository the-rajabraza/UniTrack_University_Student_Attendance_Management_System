<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\SemesterStatus;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\Semester;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and validates Semester update payloads.
 */
final class UpdateSemesterRequest extends FormRequest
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
            'status' => is_string($this->input('status')) ? mb_strtolower(trim($this->input('status'))) : $this->input('status'),
            'is_current' => $this->boolean('is_current'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Semester|null $semester */
        $semester = $this->route('semester');
        $semesterId = $semester?->id;

        return [
            'code' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[A-Z0-9-]+$/', Rule::unique(Semester::class, 'code')->ignore($semesterId)],
            'name' => ['required', 'string', 'min:3', 'max:80', Rule::unique(Semester::class, 'name')->ignore($semesterId)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
            'status' => ['required', Rule::enum(SemesterStatus::class)],
            'is_current' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Semester code may only contain uppercase letters, digits, and hyphens (e.g. FALL-2026).',
            'end_date.after' => 'Semester end date must be strictly after the start date.',
        ];
    }
}
