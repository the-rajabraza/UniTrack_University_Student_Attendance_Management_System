<?php

declare(strict_types=1);

namespace App\Http\Requests\Leave;

use App\DTOs\Leave\LeaveSubmissionData;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Services\Leave\LeaveRequestService;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Sanitizes and strictly validates Student leave request submissions, enforcing
 * active section enrollment, sensible date bounds, max span, and non-overlap.
 */
final class StoreLeaveRequest extends FormRequest
{
    use SanitizesInput;

    /**
     * @var list<int>|null
     */
    private ?array $cachedEnrolledSectionIds = null;

    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from_date' => is_string($this->input('from_date')) ? trim($this->input('from_date')) : $this->input('from_date'),
            'to_date' => is_string($this->input('to_date')) ? trim($this->input('to_date')) : $this->input('to_date'),
            'reason' => $this->sanitizePlainText($this->input('reason')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $minDate = now()->subDays(LeaveRequestService::PAST_SUBMISSION_WINDOW_DAYS)->toDateString();
        $maxDate = now()->addDays(LeaveRequestService::FUTURE_SUBMISSION_WINDOW_DAYS)->toDateString();

        return [
            'section_id' => [
                'required',
                'integer',
                'regex:/^\d+$/',
                Rule::in($this->enrolledSectionIds()),
            ],
            'from_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:' . $minDate,
                'before_or_equal:' . $maxDate,
            ],
            'to_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:from_date',
            ],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * Enforce maximum single-request span (`<= 14` days) and prevent overlapping
     * pending/approved leave requests for the same `(student_id, section_id)`.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $fromDate = (string) $this->input('from_date');
                $toDate = (string) $this->input('to_date');
                $sectionId = (int) $this->input('section_id');
                $studentId = (int) $this->user()->id;

                $from = Carbon::createFromFormat('Y-m-d', $fromDate)->startOfDay();
                $to = Carbon::createFromFormat('Y-m-d', $toDate)->startOfDay();

                if (($from->diffInDays($to) + 1) > LeaveRequestService::MAX_LEAVE_SPAN_DAYS) {
                    $validator->errors()->add(
                        'to_date',
                        sprintf('A single leave request may not exceed %d calendar days.', LeaveRequestService::MAX_LEAVE_SPAN_DAYS),
                    );

                    return;
                }

                $overlaps = app(LeaveRequestRepositoryInterface::class)->hasOverlappingActiveLeave(
                    $studentId,
                    $sectionId,
                    $fromDate,
                    $toDate,
                );

                if ($overlaps) {
                    $validator->errors()->add(
                        'from_date',
                        'You already have a pending or approved leave request overlapping these dates for this section.',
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
            'section_id.in' => 'You can only submit a leave request for a course section you are actively enrolled in.',
            'from_date.date_format' => 'Start date must follow the YYYY-MM-DD format.',
            'from_date.after_or_equal' => sprintf(
                'Leave start date cannot be more than %d days in the past.',
                LeaveRequestService::PAST_SUBMISSION_WINDOW_DAYS,
            ),
            'from_date.before_or_equal' => sprintf(
                'Leave start date cannot be more than %d days in advance.',
                LeaveRequestService::FUTURE_SUBMISSION_WINDOW_DAYS,
            ),
            'to_date.date_format' => 'End date must follow the YYYY-MM-DD format.',
            'to_date.after_or_equal' => 'End date must be on or after the start date.',
            'reason.min' => 'Please explain your leave request clearly in at least 10 characters.',
        ];
    }

    public function toDto(): LeaveSubmissionData
    {
        $validated = $this->validated();

        return new LeaveSubmissionData(
            studentId: (int) $this->user()->id,
            sectionId: (int) $validated['section_id'],
            fromDate: (string) $validated['from_date'],
            toDate: (string) $validated['to_date'],
            reason: (string) $validated['reason'],
        );
    }

    /**
     * @return list<int>
     */
    private function enrolledSectionIds(): array
    {
        if ($this->cachedEnrolledSectionIds !== null) {
            return $this->cachedEnrolledSectionIds;
        }

        $user = $this->user();
        if ($user === null) {
            return $this->cachedEnrolledSectionIds = [];
        }

        return $this->cachedEnrolledSectionIds = app(EnrollmentRepositoryInterface::class)
            ->getActiveForStudent($user->id)
            ->pluck('section_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }
}
