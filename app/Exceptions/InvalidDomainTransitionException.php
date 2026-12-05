<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * Thrown when an entity attempts an illegal state transition (for example,
 * approving or cancelling a leave request that has already been reviewed).
 */
final class InvalidDomainTransitionException extends DomainException
{
    public static function fromTo(string $entity, string $fromState, string $toState): self
    {
        return new self(
            sprintf('Cannot transition %s from "%s" to "%s".', $entity, $fromState, $toState),
        );
    }
}
