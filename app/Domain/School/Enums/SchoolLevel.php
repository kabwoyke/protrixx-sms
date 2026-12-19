<?php

declare(strict_types=1);

namespace App\Domain\School\Enums;

/** The CBC level bands a school may offer. Which ones it offers is per-school data. */
enum SchoolLevel: string
{
    case PrePrimary = 'pre_primary';
    case LowerPrimary = 'lower_primary';
    case UpperPrimary = 'upper_primary';
    case Junior = 'junior';
    case Senior = 'senior';
}
