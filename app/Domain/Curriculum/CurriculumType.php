<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

/** The two curricula in play: CBC, and the 8-4-4 forms until the last KCSE. */
enum CurriculumType: string
{
    case Cbc = 'cbc';
    case Legacy = '844';
}
