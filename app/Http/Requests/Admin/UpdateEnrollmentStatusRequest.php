<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\EnrollmentStatus;
use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates Admin transitions on a student's section enrollment status (`active`, `dropped`, `completed`).
 */
final class UpdateEnrollmentStatusRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $cleaned = $this->sanitizePlainText($this->input('status'));
        if (is_string($cleaned)) {
            $this->merge(['status' => mb_strtolower($cleaned)]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
        ];
    }
}
