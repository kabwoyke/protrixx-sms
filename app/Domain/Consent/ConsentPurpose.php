<?php

declare(strict_types=1);

namespace App\Domain\Consent;

/** What a school can ask a family to agree to. The default for every purpose is "no". */
enum ConsentPurpose: string
{
    case Photo = 'photo';
    case DataSharing = 'data_sharing';
    case Sms = 'sms';
}
