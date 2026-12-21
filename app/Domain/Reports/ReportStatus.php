<?php

declare(strict_types=1);

namespace App\Domain\Reports;

/** Draft, then the class teacher's remark, then the head's signature, then released. */
enum ReportStatus: string
{
    case Draft = 'draft';
    case Remarked = 'remarked';
    case Signed = 'signed';
    case Published = 'published';
}
