<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

enum AssessmentType: string
{
    case Formative = 'formative';
    case Opener = 'opener';
    case MidTerm = 'mid_term';
    case EndTerm = 'end_term';
    case Project = 'project';
    case Practical = 'practical';
    case Portfolio = 'portfolio';

    // 8-4-4 exam papers.
    case Cat = 'cat';
    case Mock = 'mock';

    /** Rubric and portfolio work is recorded as a level, never as a mark out of a total. */
    public function levelOnly(): bool
    {
        return $this === self::Formative || $this === self::Portfolio;
    }
}
