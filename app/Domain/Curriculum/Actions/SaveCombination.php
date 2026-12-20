<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\CombinationSubject;
use App\Domain\Curriculum\Models\OfferedPathway;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Creates or changes a combination. Learners who already chose it keep the subjects they chose:
 * their choice has its own copy.
 */
final class SaveCombination
{
    /**
     * @param  array<string, mixed>  $input  pathway, name, subject_ids
     *
     * @throws ValidationException
     */
    public function handle(array $input, ?SubjectCombination $combination = null): SubjectCombination
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);
        $input['name'] = trim((string) ($input['name'] ?? ''));

        $data = Validator::make($input, [
            'pathway' => ['required', Rule::in(OfferedPathway::query()->pluck('pathway')->all())],
            'name' => ['required', 'string', 'max:120', Rule::unique('subject_combinations', 'name')->where('tenant_id', Tenancy::current())->ignore($combination?->id)],
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['distinct', Rule::in(Subject::query()->where('band', 'senior')->where('is_active', true)->pluck('id')->all())],
        ])->validate();

        return DB::transaction(function () use ($data, $combination): SubjectCombination {
            $combination ??= new SubjectCombination;
            $combination->fill(['pathway' => $data['pathway'], 'name' => $data['name']])->save();

            CombinationSubject::query()->where('subject_combination_id', $combination->id)->delete();
            foreach ($data['subject_ids'] as $subjectId) {
                CombinationSubject::query()->create(['subject_combination_id' => $combination->id, 'subject_id' => $subjectId]);
            }

            return $combination;
        });
    }

    public function setActive(SubjectCombination $combination, bool $active): void
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);

        $combination->fill(['is_active' => $active])->save();
    }
}
