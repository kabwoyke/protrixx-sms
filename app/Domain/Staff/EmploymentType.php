<?php

declare(strict_types=1);

namespace App\Domain\Staff;

/** Who employs a member of staff: the Teachers Service Commission, the Board, or a private school. */
enum EmploymentType: string
{
    case Tsc = 'tsc';
    case Bom = 'bom';
    case Private = 'private';
}
