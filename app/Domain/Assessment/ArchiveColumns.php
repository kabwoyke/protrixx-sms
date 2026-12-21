<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

/** The archive file, the same going in and coming out. Our own layout: no official one was supplied. */
final class ArchiveColumns
{
    public const ALL = ['admission_no', 'exam_type', 'year', 'level', 'term', 'subject', 'score', 'out_of', 'grade', 'points'];

    public const EXAM_TYPES = ['std', 'kcpe', 'form'];
}
