<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Assessment\RatingFramework;
use App\Domain\School\Models\Term;
use Illuminate\Support\Collection;

/** A learner's results, ratings, comments and national results, for the data-subject tools. Those authorise the caller themselves. */
final class LearnerResults
{
    public function __construct(private readonly RatingFramework $framework) {}

    /** @return list<array<string, mixed>> */
    public function export(string $learnerId): array
    {
        $results = AssessmentResult::query()->where('learner_id', $learnerId)->orderBy('created_at')->orderBy('id')->get();
        $assessments = Assessment::query()->with(['term.academicYear', 'allocation.subject'])->whereIn('id', $results->pluck('assessment_id'))->get()->keyBy('id');

        return array_values($results->map(function (AssessmentResult $result) use ($assessments): array {
            $assessment = $assessments->get($result->assessment_id);

            return [
                'year' => $assessment?->term->academicYear->year,
                'term' => $assessment?->term->number,
                'subject' => $assessment?->allocation->subject->name,
                'assessment' => $assessment?->title,
                'score' => $result->score,
                'out_of' => $assessment?->out_of,
                'level' => $result->level,
                'absent' => $result->is_absent,
                'exempt' => $result->is_exempt,
            ];
        })->all());
    }

    /** @return array{ratings: list<array<string, mixed>>, comments: list<array<string, mixed>>, national_results: list<array<string, mixed>>, archived_results: list<array<string, mixed>>} */
    public function exportRecords(string $learnerId): array
    {
        $ratings = LearnerRating::query()->where('learner_id', $learnerId)->orderBy('term_id')->orderBy('item_code')->get();
        $comments = LearnerComment::query()->where('learner_id', $learnerId)->orderBy('term_id')->get();
        $terms = Term::query()->with('academicYear')->whereIn('id', [...$ratings->pluck('term_id'), ...$comments->pluck('term_id')])->get()->keyBy('id');
        $names = array_merge([], ...array_values($this->framework->areas()));
        $when = fn (string $termId): array => ['year' => $terms->get($termId)?->academicYear->year, 'term' => $terms->get($termId)?->number];

        return [
            'ratings' => array_values($ratings->map(fn (LearnerRating $r): array => $when($r->term_id) + ['area' => $r->area, 'item' => $names[$r->item_code] ?? $r->item_code, 'rating' => $r->rating])->all()),
            'national_results' => array_values(NationalResult::query()->where('learner_id', $learnerId)->orderBy('year')->orderBy('subject')->get()
                ->map(fn (NationalResult $n): array => ['exam' => $n->exam->value, 'year' => $n->year, 'subject' => $n->subject, 'level' => $n->level, 'score' => $n->score])->all()),
            'archived_results' => $this->archived($learnerId),
            'comments' => array_values($comments->map(fn (LearnerComment $c): array => $when($c->term_id) + ['comment' => $c->body])->all()),
        ];
    }

    /** @return list<array<string, mixed>> old results, as they were imported */
    public function archived(string $learnerId): array
    {
        return array_values(ArchiveResult::query()->where('learner_id', $learnerId)->orderByDesc('year')->orderBy('exam_type')->orderBy('level')->orderBy('term')->orderBy('subject')->get()
            ->map(fn (ArchiveResult $r): array => ['exam' => $r->exam_type, 'year' => $r->year, 'level' => $r->level, 'term' => $r->term, 'subject' => $r->subject,
                'score' => $r->score, 'out_of' => $r->out_of, 'grade' => $r->grade, 'points' => $r->points])->all());
    }

    /**
     * Whether anything has been recorded about these learners.
     *
     * @param  Collection<int, string>  $learnerIds
     */
    public function exists(Collection $learnerIds): bool
    {
        return AssessmentResult::query()->whereIn('learner_id', $learnerIds)->exists()
            || LearnerRating::query()->whereIn('learner_id', $learnerIds)->exists()
            || LearnerComment::query()->whereIn('learner_id', $learnerIds)->exists()
            || NationalResult::query()->whereIn('learner_id', $learnerIds)->exists()
            || ArchiveResult::query()->whereIn('learner_id', $learnerIds)->exists();
    }

    public function erase(string $learnerId): void
    {
        ArchiveResult::query()->where('learner_id', $learnerId)->delete();
        NationalResult::query()->where('learner_id', $learnerId)->delete();
        LearnerRating::query()->where('learner_id', $learnerId)->delete();
        LearnerComment::query()->where('learner_id', $learnerId)->delete();
        AssessmentResult::query()->where('learner_id', $learnerId)->delete();
    }
}
