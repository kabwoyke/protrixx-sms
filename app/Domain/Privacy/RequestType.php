<?php

declare(strict_types=1);

namespace App\Domain\Privacy;

/** What a parent or an adult learner may ask a school to do with their data. */
enum RequestType: string
{
    case Export = 'export';
    case Restrict = 'restrict';
    case Correct = 'correct';
    case Erase = 'erase';
}
