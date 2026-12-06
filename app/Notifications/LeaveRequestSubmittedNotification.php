<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email-only notification sent to a section's assigned Teacher when an enrolled
 * Student submits a new leave request (skipped silently if Teacher has no email).
 */
final class LeaveRequestSubmittedNotification extends Notification
{
    public function __construct(
        public readonly LeaveRequest $leaveRequest,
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
        $this->leaveRequest->loadMissing(['student', 'section.course', 'section.semester']);

        $courseCode = $this->leaveRequest->section->course->code;
        $studentName = $this->leaveRequest->student->name;
        $rollNumber = (string) $this->leaveRequest->student->roll_number;

        return (new MailMessage)
            ->subject(sprintf('[UniTrack] New Leave Request — %s (%s · %s)', $studentName, $courseCode, $this->leaveRequest->section->name))
            ->view('mail.leave-submitted', [
                'teacherName' => (string) ($notifiable->name ?? 'Instructor'),
                'studentName' => $studentName,
                'studentId' => $rollNumber,
                'courseCode' => $courseCode,
                'courseTitle' => $this->leaveRequest->section->course->title,
                'sectionName' => $this->leaveRequest->section->name,
                'fromDate' => $this->leaveRequest->from_date->format('D, M j, Y'),
                'toDate' => $this->leaveRequest->to_date->format('D, M j, Y'),
                'dayCount' => (int) $this->leaveRequest->from_date->diffInDays($this->leaveRequest->to_date) + 1,
                'reason' => $this->leaveRequest->reason,
                'actionUrl' => route('teacher.leaves.index', ['status' => 'pending']),
            ]);
    }
}
