<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

/** The national assessments a CBC learner sits: KPSEA in Grade 6, KJSEA in Grade 9. */
enum NationalExam: string
{
    case Kpsea = 'kpsea';
    case Kjsea = 'kjsea';

    public function label(): string
    {
        return strtoupper($this->value);
    }
}
