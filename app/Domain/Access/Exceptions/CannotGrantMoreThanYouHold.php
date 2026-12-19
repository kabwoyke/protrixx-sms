<?php

declare(strict_types=1);

namespace App\Domain\Access\Exceptions;

use RuntimeException;

/** Thrown when someone tries to give out an ability they do not hold themselves. */
final class CannotGrantMoreThanYouHold extends RuntimeException
{
    /**
     * @param  list<string>  $abilities
     */
    public function __construct(public readonly array $abilities)
    {
        parent::__construct('You can only give out abilities you hold yourself.');
    }
}
