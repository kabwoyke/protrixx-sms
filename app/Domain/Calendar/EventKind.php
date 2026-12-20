<?php

declare(strict_types=1);

namespace App\Domain\Calendar;

enum EventKind: string
{
    case Holiday = 'holiday';
    case HalfTerm = 'half_term';
    case ExamWindow = 'exam_window';
    case Event = 'event';
}
