<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Models\GradingScheme;
use Illuminate\Database\Eloquent\Collection;

/**
 * The published schemes an 8-4-4 exam may use: percentage scales only, because combined exams and
 * total marks add percentages.
 */
final class ExamSchemes
{
    /** @return Collection<int, GradingScheme> */
    public function all(): Collection
    {
        return GradingScheme::query()->whereNotNull('published_at')->orderBy('name')->orderByDesc('version')->get()
            ->filter(fn (GradingScheme $s): bool => $s->definition['scale']['min'] === '0' && $s->definition['scale']['max'] === '100')
            ->values();
    }

    /** @return Collection<int, GradingScheme> those that can also make a mean grade */
    public function withMeanGrade(): Collection
    {
        return $this->all()->filter(fn (GradingScheme $s): bool => isset($s->definition['mean_grade']))->values();
    }
}
