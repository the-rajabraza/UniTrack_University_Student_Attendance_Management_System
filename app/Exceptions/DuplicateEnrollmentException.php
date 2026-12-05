<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * Thrown when attempting to enroll a student who already holds an enrollment
 * record in the target section.
 */
final class DuplicateEnrollmentException extends DomainException
{
    public static function forStudentInSection(string $studentIdentifier, string $sectionLabel): self
    {
        return new self(
            sprintf('Student %s is already enrolled in section %s.', $studentIdentifier, $sectionLabel),
        );
    }
}
