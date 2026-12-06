<?php

declare(strict_types=1);

namespace App\Http\Requests\Leave;

use App\DTOs\Leave\LeaveDecisionData;
use App\Enums\LeaveRequestStatus;
use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\LeaveRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sanitizes and strictly validates Teacher or Administrator approve/reject leave decisions.
 */
final class DecideLeaveRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        /** @var LeaveRequest|null $leaveRequest */
        $leaveRequest = $this->route('leaveRequest');
        $user = $this->user();

        if ($user === null || $leaveRequest === null) {
            return false;
        }

        return $user->can('review', $leaveRequest);
    }

    protected function prepareForValidation(): void
    {
        $decision = is_string($this->input('decision'))
            ? mb_strtolower(trim($this->input('decision')))
            : $this->input('decision');

        $this->merge([
            'decision' => $decision,
            'review_remarks' => $this->sanitizePlainText($this->input('review_remarks')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isRejecting = $this->input('decision') === LeaveRequestStatus::Rejected->value;

        return [
            'decision' => [
                'required',
                'string',
                Rule::in([
                    LeaveRequestStatus::Approved->value,
                    LeaveRequestStatus::Rejected->value,
                ]),
            ],
            'review_remarks' => $isRejecting
                ? ['required', 'string', 'min:5', 'max:500']
                : ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.in' => 'Decision must be either approved or rejected.',
            'review_remarks.required' => 'Please provide a brief rejection reason (at least 5 characters) for the student.',
            'review_remarks.min' => 'Rejection remarks must be at least 5 characters long.',
        ];
    }

    public function toDto(): LeaveDecisionData
    {
        $validated = $this->validated();

        return new LeaveDecisionData(
            decision: LeaveRequestStatus::from((string) $validated['decision']),
            reviewerId: (int) $this->user()->id,
            remarks: $validated['review_remarks'] ?? null,
            ipAddress: $this->ip(),
        );
    }
}
