<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LeaveRequestDecided;
use App\Notifications\LeaveRequestStatusNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Listens to `LeaveRequestDecided` and dispatches an Email-only decision alert
 * strictly when the student has added an email address on file.
 */
final class SendLeaveDecisionNotification
{
    public function handle(LeaveRequestDecided $event): void
    {
        $leave = $event->leaveRequest->loadMissing(['student', 'section.course', 'reviewer']);
        $student = $leave->student;

        if (! $student->hasNotificationEmail() || ! config('unitrack.notifications.send_email_alerts', true)) {
            return;
        }

        try {
            $student->notify(new LeaveRequestStatusNotification($leave, $event->syncedSessionsCount));
        } catch (Throwable $exception) {
            Log::warning('Failed to dispatch leave decision email notification.', [
                'leave_request_id' => $leave->id,
                'student_id' => $student->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
