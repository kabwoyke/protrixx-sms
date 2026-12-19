<?php

declare(strict_types=1);

namespace App\Domain\Platform\Enums;

enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
