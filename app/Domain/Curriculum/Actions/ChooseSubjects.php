<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\OfferedPathway;
use App\Domain\Curriculum\Models\SelectionSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Curriculum\SelectionBand;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Records a learner's subjects: a combination in senior school, a list of subjects in Forms 3 and
 * 4. An earlier choice is ended on the same date, never overwritten.
 */
final class ChooseSubjects
{
    public function __construct(
        private readonly SelectionBand $bands,
        private readonly TenantSettings $settings,
        private readonly VisibleLearners $visible,
    ) {}

    /**
     * @param  array<string, mixed>  $input  chosen_on, reason, and combination_id or subject_ids
     *
     * @throws ValidationException
     */
    public function handle(Learner $learner, array $input): SubjectSelection
    {
        Gate::authorize(PermissionCatalogue::SELECTIONS_MANAGE);
        $learner = $this->visible->query()->findOrFail($learner->id);

        $band = $this->bands->for($learner);
        if ($band === null) {
            throw ValidationException::withMessages(['chosen_on' => __('ui.selections.not_choosing')]);
        }

        return DB::transaction(function () use ($learner, $band, $input): SubjectSelection {
            Learner::query()->whereKey($learner->id)->lockForUpdate()->firstOrFail();
            $current = SubjectSelection::query()->where('learner_id', $learner->id)->whereNull('ended_on')->first();

            $data = Validator::make($input, [
                'chosen_on' => ['required', 'date_format:Y-m-d', ...($current === null ? [] : ['after_or_equal:'.$current->chosen_on->toDateString()])],
                'reason' => ['nullable', 'string', 'max:255'],
            ])->validate();

            [$combinationId, $subjectIds] = $band === 'senior' ? $this->fromCombination($input) : [null, $this->fromList($input)];

            $current?->fill(['ended_on' => $data['chosen_on']])->save();

            $selection = SubjectSelection::query()->create([
                'learner_id' => $learner->id, 'band' => $band, 'subject_combination_id' => $combinationId,
                'chosen_on' => $data['chosen_on'], 'reason' => ($data['reason'] ?? '') === '' ? null : $data['reason'],
                'recorded_by_user_id' => Auth::id(),
            ]);
            foreach ($subjectIds as $subjectId) {
                SelectionSubject::query()->create(['subject_selection_id' => $selection->id, 'subject_id' => $subjectId]);
            }

            return $selection;
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: string, 1: list<string>}
     */
    private function fromCombination(array $input): array
    {
        $combination = SubjectCombination::query()->with('subjects')->where('is_active', true)
            ->whereIn('pathway', OfferedPathway::query()->pluck('pathway'))
            ->find((string) ($input['combination_id'] ?? ''));

        if ($combination === null) {
            throw ValidationException::withMessages(['combination_id' => __('ui.selections.choose_combination')]);
        }

        return [$combination->id, array_values($combination->subjects->modelKeys())];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    private function fromList(array $input): array
    {
        $min = (int) $this->settings->get(SettingCatalogue::LEGACY_SUBJECTS_MIN);
        $max = (int) $this->settings->get(SettingCatalogue::LEGACY_SUBJECTS_MAX);

        $data = Validator::make($input, [
            'subject_ids' => ['required', 'array', 'min:'.max(1, $min), ...($max > 0 ? ['max:'.$max] : [])],
            'subject_ids.*' => ['distinct', Rule::in(Subject::query()->where('band', 'legacy')->where('is_active', true)->pluck('id')->all())],
        ])->validate();

        return array_values($data['subject_ids']);
    }
}
