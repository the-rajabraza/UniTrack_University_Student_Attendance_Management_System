<?php

declare(strict_types=1);

namespace App\Http\Requests\Report;

use App\DTOs\Report\ReportFilterData;
use App\Http\Requests\Concerns\SanitizesInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and strictly validates multi-dimensional Attendance Report,
 * Shortage Watchlist, and CSV/PDF export query parameters.
 */
final class AttendanceReportFilterRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $sortBy = is_string($this->input('sort_by')) ? mb_strtolower(trim($this->input('sort_by'))) : null;
        $sortDir = is_string($this->input('sort_dir')) ? mb_strtolower(trim($this->input('sort_dir'))) : null;

        $this->merge([
            'semester_id' => $this->emptyToNull($this->input('semester_id')),
            'department_id' => $this->emptyToNull($this->input('department_id')),
            'course_id' => $this->emptyToNull($this->input('course_id')),
            'section_id' => $this->emptyToNull($this->input('section_id')),
            'student_id' => $this->emptyToNull($this->input('student_id')),
            'date_from' => $this->emptyToNull($this->input('date_from')),
            'date_to' => $this->emptyToNull($this->input('date_to')),
            'search' => $this->sanitizePlainText($this->input('search')),
            'sort_by' => ($sortBy !== null && $sortBy !== '') ? $sortBy : null,
            'sort_dir' => ($sortDir !== null && $sortDir !== '') ? $sortDir : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'semester_id' => ['nullable', 'integer', 'regex:/^\d+$/', Rule::exists('semesters', 'id')],
            'department_id' => ['nullable', 'integer', 'regex:/^\d+$/', Rule::exists('departments', 'id')],
            'course_id' => ['nullable', 'integer', 'regex:/^\d+$/', Rule::exists('courses', 'id')],
            'section_id' => ['nullable', 'integer', 'regex:/^\d+$/', Rule::exists('sections', 'id')],
            'student_id' => ['nullable', 'integer', 'regex:/^\d+$/', Rule::exists('users', 'id')],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'shortage_only' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:120'],
            'sort_by' => ['nullable', 'string', Rule::in(ReportFilterData::ALLOWED_SORT_COLUMNS)],
            'sort_dir' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_from.date_format' => 'Start date must follow the YYYY-MM-DD format.',
            'date_to.date_format' => 'End date must follow the YYYY-MM-DD format.',
            'date_to.after_or_equal' => 'End date must be on or after the start date.',
            'sort_by.in' => 'Requested sort column is not permitted.',
            'sort_dir.in' => 'Sort direction must be ascending (asc) or descending (desc).',
        ];
    }

    public function toDto(): ReportFilterData
    {
        $validated = $this->validated();

        return new ReportFilterData(
            semesterId: isset($validated['semester_id']) ? (int) $validated['semester_id'] : null,
            departmentId: isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            courseId: isset($validated['course_id']) ? (int) $validated['course_id'] : null,
            sectionId: isset($validated['section_id']) ? (int) $validated['section_id'] : null,
            studentId: isset($validated['student_id']) ? (int) $validated['student_id'] : null,
            dateFrom: isset($validated['date_from']) ? (string) $validated['date_from'] : null,
            dateTo: isset($validated['date_to']) ? (string) $validated['date_to'] : null,
            shortageOnly: $this->boolean('shortage_only'),
            search: isset($validated['search']) ? (string) $validated['search'] : null,
            sortBy: (string) ($validated['sort_by'] ?? 'percentage'),
            sortDirection: (string) ($validated['sort_dir'] ?? 'asc'),
        );
    }

    private function emptyToNull(mixed $value): mixed
    {
        if (is_string($value)) {
            $trimmed = trim($value);

            return $trimmed === '' ? null : $trimmed;
        }

        return $value;
    }
}
