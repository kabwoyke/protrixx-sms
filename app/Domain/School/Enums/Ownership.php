<?php

declare(strict_types=1);

namespace App\Domain\School\Enums;

enum Ownership: string
{
    case Public = 'public';
    case Private = 'private';
}
