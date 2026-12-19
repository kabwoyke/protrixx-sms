<?php

declare(strict_types=1);

namespace App\Domain\Admissions;

/** Where an application stands. Admitted and declined are final. */
enum ApplicationStatus: string
{
    case Applied = 'applied';
    case Interview = 'interview';
    case Admitted = 'admitted';
    case Declined = 'declined';

    public function isOpen(): bool
    {
        return $this === self::Applied || $this === self::Interview;
    }
}
