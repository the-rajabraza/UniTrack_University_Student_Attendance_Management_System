<?php

declare(strict_types=1);

namespace App\Notifications;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\Models\Section;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email-only alert dispatched when a Student's attendance in an active section
 * drops strictly below the configured 75.00% threshold.
 *
 * Implements `ShouldQueue` so production runs non-blocking via `QUEUE_CONNECTION=database`
 * while local development (`QUEUE_CONNECTION=sync`) delivers immediately.
 * Strictly checks `filled($notifiable->email)` and returns `[]` when no email
 * address is on file (never uses database/in-app/SMS channels).
 */
final class AttendanceShortageNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly Section $section,
        public readonly AttendanceSummaryData $summary,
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
        $this->section->loadMissing(['course', 'semester', 'teacher']);

        $courseCode = $this->section->course->code;
        $courseTitle = $this->section->course->title;
        $percentageLabel = $this->summary->formattedPercentage();
        $thresholdLabel = number_format($this->summary->threshold, 2) . '%';

        return (new MailMessage)
            ->subject(sprintf('[UniTrack] Attendance Shortage Alert — %s (%s)', $courseCode, $percentageLabel))
            ->view('mail.attendance-shortage', [
                'studentName' => (string) ($notifiable->name ?? 'Student'),
                'studentId' => (string) ($notifiable->roll_number ?? ''),
                'courseCode' => $courseCode,
                'courseTitle' => $courseTitle,
                'sectionName' => $this->section->name,
                'semesterName' => $this->section->semester->name,
                'instructorName' => $this->section->teacher?->name ?? 'Assigned Instructor',
                'summary' => $this->summary,
                'percentageLabel' => $percentageLabel,
                'thresholdLabel' => $thresholdLabel,
                'actionUrl' => route('student.attendance.show', $this->section),
            ]);
    }
}
