<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

enum ExamKind: string
{
    case Cat = 'cat';
    case MidTerm = 'mid_term';
    case EndTerm = 'end_term';
    case Mock = 'mock';

    /** Weights other exams; it has no papers of its own. */
    case Combined = 'combined';
}
