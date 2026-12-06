<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\LeaveRequestStatus;
use App\Models\LeaveRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email-only notification sent to a Student when their leave request is approved
 * or rejected (skipped silently if the Student has not added an email address).
 */
final class LeaveRequestStatusNotification extends Notification
{
    public function __construct(
        public readonly LeaveRequest $leaveRequest,
        public readonly int $syncedSessionsCount = 0,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if (! config('unitrack.notifications.send_email_alerts', true) || blank($notifiable->email ?? null)) {
            return [];
        }

        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->leaveRequest->loadMissing(['section.course', 'reviewer']);

        $isApproved = $this->leaveRequest->status === LeaveRequestStatus::Approved;
        $statusWord = $isApproved ? 'Approved' : 'Rejected';
        $courseCode = $this->leaveRequest->section->course->code;

        return (new MailMessage)
            ->subject(sprintf('[UniTrack] Leave Request %s — %s (%s)', $statusWord, $courseCode, $this->leaveRequest->section->name))
            ->view('mail.leave-decision', [
                'studentName' => (string) ($notifiable->name ?? 'Student'),
                'isApproved' => $isApproved,
                'statusWord' => $statusWord,
                'courseCode' => $courseCode,
                'courseTitle' => $this->leaveRequest->section->course->title,
                'sectionName' => $this->leaveRequest->section->name,
                'fromDate' => $this->leaveRequest->from_date->format('D, M j, Y'),
                'toDate' => $this->leaveRequest->to_date->format('D, M j, Y'),
                'reviewerName' => $this->leaveRequest->reviewer?->name ?? 'Academic Reviewer',
                'reviewRemarks' => $this->leaveRequest->review_remarks,
                'syncedSessionsCount' => $this->syncedSessionsCount,
                'actionUrl' => route('student.leaves.index'),
            ]);
    }
}
