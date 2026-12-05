<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * Thrown when a teacher attempts to modify attendance after the 24-hour edit
 * window has elapsed or when an administrator has manually locked the session.
 */
final class AttendanceEditWindowExpiredException extends DomainException
{
    public static function forSession(int $sessionId, int $windowHours): self
    {
        return new self(
            sprintf(
                'Class session #%d can no longer be edited because the %d-hour teacher edit window has closed. Contact an Administrator for an audited override.',
                $sessionId,
                $windowHours,
            ),
        );
    }

    public static function sessionLocked(int $sessionId): self
    {
        return new self(
            sprintf(
                'Class session #%d has been locked by an Administrator and requires an administrative override to modify.',
                $sessionId,
            ),
        );
    }
}
