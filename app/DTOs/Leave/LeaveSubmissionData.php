<?php

declare(strict_types=1);

namespace App\DTOs\Leave;

/**
 * Immutable payload representing a validated Student leave request submission.
 */
final readonly class LeaveSubmissionData
{
    public function __construct(
        public int $studentId,
        public int $sectionId,
        public string $fromDate,
        public string $toDate,
        public string $reason,
    ) {}
}
