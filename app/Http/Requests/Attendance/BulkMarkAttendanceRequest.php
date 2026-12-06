<?php

declare(strict_types=1);

namespace App\Http\Requests\Attendance;

use App\DTOs\Attendance\AttendanceRecordInput;
use App\DTOs\Attendance\BulkAttendanceData;
use App\Enums\AttendanceStatus;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\ClassSession;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Sanitizes and strictly validates bulk section attendance submissions for both
 * Teacher marking (within the 24-hour window) and Administrator overrides.
 */
final class BulkMarkAttendanceRequest extends FormRequest
{
    use SanitizesInput;

    /**
     * @var list<int>|null
     */
    private ?array $cachedActiveStudentIds = null;

    public function authorize(): bool
    {
        /** @var ClassSession|null $session */
        $session = $this->route('session');
        $user = $this->user();

        if ($user === null || $session === null) {
            return false;
        }

        if ($this->isAdminOverrideRoute()) {
            return $user->can('overrideAttendance', $session);
        }

        return $user->can('markAttendance', $session);
    }

    protected function prepareForValidation(): void
    {
        $rawRecords = $this->input('records');
        $normalizedRecords = [];

        if (is_array($rawRecords)) {
            foreach (array_values($rawRecords) as $item) {
                if (! is_array($item)) {
                    $normalizedRecords[] = $item;

                    continue;
                }

                $normalizedRecords[] = [
                    'student_id' => $item['student_id'] ?? null,
                    'status' => is_string($item['status'] ?? null) ? strtolower(trim($item['status'])) : ($item['status'] ?? null),
                    'remarks' => $this->sanitizePlainText($item['remarks'] ?? null),
                ];
            }
        }

        $rawReason = $this->input('reason') ?? $this->input('edit_reason');

        $this->merge([
            'records' => $normalizedRecords,
            'reason' => $this->sanitizePlainText($rawReason),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var ClassSession|null $session */
        $session = $this->route('session');
        $activeIds = $this->activeStudentIds();
        $requiresReason = $this->requiresMandatoryReason($session);

        return [
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => [
                'required',
                'integer',
                'distinct',
                Rule::in($activeIds),
            ],
            'records.*.status' => [
                'required',
                'string',
                Rule::enum(AttendanceStatus::class),
            ],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
            'reason' => $requiresReason
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Ensure every active enrolled student in the section receives an attendance status.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $activeIds = $this->activeStudentIds();

                if ($activeIds === []) {
                    $validator->errors()->add(
                        'records',
                        'Cannot record attendance for a section that has zero active enrolled students.',
                    );

                    return;
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $records = (array) $this->input('records', []);
                if (count($records) !== count($activeIds)) {
                    $validator->errors()->add(
                        'records',
                        sprintf(
                            'Attendance submission must include all %d active enrolled student(s) in this section.',
                            count($activeIds),
                        ),
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records.required' => 'Please provide attendance statuses for the active section roster.',
            'records.*.student_id.in' => 'One or more submitted students are not actively enrolled in this section.',
            'records.*.student_id.distinct' => 'Duplicate student entries were detected in the attendance submission.',
            'records.*.status.required' => 'Every enrolled student must have an attendance status selected.',
            'records.*.status.enum' => 'Invalid attendance status selected. Choose Present, Absent, Late, or Leave.',
            'reason.required' => 'An audit reason (at least 5 characters) is mandatory when updating recorded attendance or performing an Administrator override.',
            'reason.min' => 'Please provide a meaningful audit reason of at least 5 characters.',
        ];
    }

    /**
     * Build an immutable `BulkAttendanceData` DTO from validated request data.
     */
    public function toDto(): BulkAttendanceData
    {
        /** @var ClassSession $session */
        $session = $this->route('session');
        $validated = $this->validated();

        $inputs = [];
        foreach ($validated['records'] as $row) {
            $inputs[] = new AttendanceRecordInput(
                studentId: (int) $row['student_id'],
                status: AttendanceStatus::from((string) $row['status']),
                remarks: $row['remarks'] ?? null,
            );
        }

        return new BulkAttendanceData(
            sessionId: $session->id,
            records: $inputs,
            reason: $validated['reason'] ?? null,
            ipAddress: $this->ip(),
        );
    }

    public function isAdminOverrideRoute(): bool
    {
        return $this->routeIs('admin.sessions.attendance.*');
    }

    private function requiresMandatoryReason(?ClassSession $session): bool
    {
        if ($this->isAdminOverrideRoute()) {
            return true;
        }

        return $session !== null && $session->marked_at !== null;
    }

    /**
     * @return list<int>
     */
    private function activeStudentIds(): array
    {
        if ($this->cachedActiveStudentIds !== null) {
            return $this->cachedActiveStudentIds;
        }

        /** @var ClassSession|null $session */
        $session = $this->route('session');

        return $this->cachedActiveStudentIds = $session !== null
            ? app(EnrollmentRepositoryInterface::class)->getActiveStudentIdsForSection($session->section_id)
            : [];
    }
}
