<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * Thrown when adding active enrollments would exceed `sections.capacity`.
 */
final class SectionCapacityExceededException extends DomainException
{
    public static function forSection(string $sectionLabel, int $capacity): self
    {
        return new self(
            sprintf('Cannot enroll students into %s because maximum capacity (%d seats) has been reached.', $sectionLabel, $capacity),
        );
    }
}
