<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Curriculum\Models\CombinationSubject;
use App\Domain\Curriculum\Models\SelectionSubject;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\Term;
use Illuminate\Support\Collection;

/**
 * The learners to be marked for an assessment, or rated in a class: admission number and name, nothing else. A subject
 * teacher reaches names only this way; VisibleLearners is not widened.
 *
 * A subject that learners choose lists only those who chose it. A learner whose processing is
 * restricted is left out.
 */
final class Roster
{
    public function __construct(private readonly AssessmentAccess $access, private readonly RatingAccess $ratings) {}

    /**
     * @return array{learners: list<array{id: string, admission_no: string, name: string}>, without_choice: int}
     */
    public function for(Assessment $assessment): array
    {
        $assessment = $this->access->assessments()->with(['term', 'allocation'])->whereKey($assessment->id)->firstOrFail();

        $ids = $this->enrolledIds($assessment->allocation->class_group_id, $assessment->term);

        $without = 0;
        $subjectId = $assessment->allocation->subject_id;
        $selections = SubjectSelection::query()->whereIn('learner_id', $ids)->whereNull('ended_on')->get(['id', 'learner_id']);
        $chosen = SelectionSubject::query()->whereIn('subject_selection_id', $selections->modelKeys())->where('subject_id', $subjectId)->pluck('subject_selection_id');

        if ($chosen->isNotEmpty() || CombinationSubject::query()->where('subject_id', $subjectId)->exists()) {
            $without = $ids->diff($selections->pluck('learner_id'))->count();
            $ids = $selections->whereIn('id', $chosen)->pluck('learner_id');
        }

        return ['learners' => $this->named($ids), 'without_choice' => $without];
    }

    /**
     * Everyone in a class that the signed-in person may rate, for one term.
     *
     * @return list<array{id: string, admission_no: string, name: string}>
     */
    public function inClass(ClassGroup $class, Term $term): array
    {
        $class = $this->ratings->classes()->whereKey($class->id)->firstOrFail();

        return $this->named($this->enrolledIds($class->id, $term));
    }

    /**
     * In the class at some point during the term, so past terms still list who was there.
     *
     * @return Collection<int, string>
     */
    private function enrolledIds(string $classGroupId, Term $term): Collection
    {
        return Enrolment::query()->where('class_group_id', $classGroupId)
            ->whereDate('started_on', '<=', $term->ends_on)
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $term->starts_on))
            ->pluck('learner_id')->unique()->values();
    }

    /**
     * @param  Collection<int, string>  $ids
     * @return list<array{id: string, admission_no: string, name: string}>
     */
    private function named(Collection $ids): array
    {
        return array_values(Learner::query()->whereIn('id', $ids)->whereNull('processing_restricted_at')
            ->orderBy('first_name')->orderBy('last_name')->orderBy('admission_no')
            ->get(['id', 'tenant_id', 'admission_no', 'first_name', 'middle_name', 'last_name'])
            ->map(fn (Learner $l): array => ['id' => $l->id, 'admission_no' => $l->admission_no, 'name' => $l->fullName()])
            ->all());
    }
}
