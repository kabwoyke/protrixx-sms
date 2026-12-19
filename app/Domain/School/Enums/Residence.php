<?php

declare(strict_types=1);

namespace App\Domain\School\Enums;

enum Residence: string
{
    case Day = 'day';
    case Boarding = 'boarding';
    case Mixed = 'mixed';
}
