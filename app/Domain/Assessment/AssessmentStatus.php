<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

/** Marks change only while a draft. */
enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Locked = 'locked';
}
