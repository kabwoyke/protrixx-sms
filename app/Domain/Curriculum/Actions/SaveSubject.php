<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\SchoolBands;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Adds the school's own subject, or renames and regroups one it has. Its band never changes. */
final class SaveSubject
{
    public function __construct(private readonly SchoolBands $bands) {}

    /**
     * @param  array<string, mixed>  $input  band (new only), name, subject_group, pathway
     *
     * @throws ValidationException
     */
    public function handle(array $input, ?Subject $subject = null): Subject
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);

        $band = $subject === null ? (string) ($input['band'] ?? '') : $subject->band;
        $input = ['band' => $band, 'name' => trim((string) ($input['name'] ?? ''))] + $input;

        $data = Validator::make($input, [
            'band' => ['required', Rule::in($this->bands->all())],
            'name' => ['required', 'string', 'max:120', Rule::unique('subjects', 'name')->where('tenant_id', Tenancy::current())->where('band', $band)->ignore($subject?->id)],
            'subject_group' => ['nullable', 'string', 'max:60'],
            'pathway' => ['nullable', Rule::in((array) config('kenya.pathways'))],
        ])->validate();

        $values = [
            'name' => $data['name'],
            'subject_group' => ($data['subject_group'] ?? '') === '' ? null : $data['subject_group'],
            'pathway' => $band === 'senior' && ($data['pathway'] ?? '') !== '' ? $data['pathway'] : null,
        ];

        if ($subject === null) {
            return Subject::query()->create($values + ['band' => $band, 'curriculum' => $this->bands->curriculumFor($band)->value]);
        }

        $subject->fill($values)->save();

        return $subject;
    }
}
