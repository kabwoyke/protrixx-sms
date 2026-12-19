<?php

declare(strict_types=1);

namespace App\Domain\Access\Exceptions;

use RuntimeException;

/** Thrown when a change would leave a school with nobody able to manage roles. */
final class WouldLockOutSchool extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('At least one active member must keep the ability to manage roles.');
    }
}
