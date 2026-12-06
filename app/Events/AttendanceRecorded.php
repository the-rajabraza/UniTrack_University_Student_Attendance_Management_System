<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched after a section's attendance records and immutable audit rows commit.
 *
 * Consumed by downstream shortage detection listeners (Phase 7) to evaluate
 * real-time `< 75.00%` email alerts without coupling SMTP latency to persistence.
 */
final class AttendanceRecorded
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param list<int> $affectedStudentIds
     */
    public function __construct(
        public readonly ClassSession $session,
        public readonly User $actor,
        public readonly array $affectedStudentIds,
        public readonly bool $isInitialMarking,
        public readonly bool $isAdminOverride,
    ) {}
}
