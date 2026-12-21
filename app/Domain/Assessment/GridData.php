<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;

/**
 * Everything a mark grid needs, and nothing more about a child than their name and admission
 * number.
 *
 * @phpstan-import-type Entry from EntryView
 */
final class GridData
{
    public function __construct(private readonly AssessmentAccess $access, private readonly Roster $roster) {}

    /**
     * @return array{assessment: array<string, mixed>, scheme: array<string, mixed>, learners: list<array{id: string, admission_no: string, name: string}>, without_choice: int, entries: list<Entry>}
     */
    public function for(Assessment $assessment): array
    {
        $assessment = $this->access->assessments()->with('scheme')->whereKey($assessment->id)->firstOrFail();
        $roster = $this->roster->for($assessment);

        return [
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'type' => $assessment->type->value,
                'out_of' => $assessment->out_of,
                'status' => $assessment->status->value,
            ],
            'scheme' => $assessment->scheme->definition,
            'learners' => $roster['learners'],
            'without_choice' => $roster['without_choice'],
            'entries' => array_values(AssessmentResult::query()->where('assessment_id', $assessment->id)
                ->whereIn('learner_id', array_column($roster['learners'], 'id'))->get()
                ->map(fn (AssessmentResult $r): array => EntryView::of($r))->all()),
        ];
    }
}
