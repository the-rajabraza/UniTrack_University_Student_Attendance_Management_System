<?php

declare(strict_types=1);

namespace App\DTOs\Leave;

use App\Enums\LeaveRequestStatus;

/**
 * Immutable payload capturing a Teacher or Administrator approve/reject decision.
 */
final readonly class LeaveDecisionData
{
    public function __construct(
        public LeaveRequestStatus $decision,
        public int $reviewerId,
        public ?string $remarks = null,
        public ?string $ipAddress = null,
    ) {}
}
