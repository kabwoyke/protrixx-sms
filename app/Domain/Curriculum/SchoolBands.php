<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

use App\Domain\Classes\Models\Level;
use App\Domain\Platform\Models\Tenant;

/**
 * The level bands the current school works in: those it says it offers, plus any it has classes'
 * levels for (which is how the 8-4-4 forms appear).
 */
final class SchoolBands
{
    /** @return list<string> in the order of config('kenya.levels') */
    public function all(): array
    {
        $mine = [...(array) Tenant::current()->levels, ...Level::query()->pluck('band')->all()];

        return array_values(array_intersect(array_keys((array) config('kenya.levels')), $mine));
    }

    public function curriculumFor(string $band): CurriculumType
    {
        return $band === 'legacy' ? CurriculumType::Legacy : CurriculumType::Cbc;
    }
}
