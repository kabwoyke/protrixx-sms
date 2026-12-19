<?php

declare(strict_types=1);

namespace App\Http\Api;

use RuntimeException;

/**
 * Throw from an API endpoint to answer with a specific stable error code. The message comes from the
 * api language files under errors.<code>, so every code needs an English and a Swahili entry.
 */
final class ApiError extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $errorCode)
    {
        parent::__construct($errorCode);
    }
}
