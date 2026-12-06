<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Dispatched after a pending leave request is approved or rejected and any
 * matching class sessions have been atomically synchronized.
 */
final class LeaveRequestDecided
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly LeaveRequest $leaveRequest,
        public readonly int $syncedSessionsCount = 0,
    ) {}
}
