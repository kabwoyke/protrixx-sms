<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\ExamSchemes;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Sets up an 8-4-4 exam for a form. Its subjects and papers come next. */
final class CreateExam
{
    public function __construct(private readonly ExamSchemes $schemes) {}

    /**
     * @param  array<string, mixed>  $input  term_id, level_id, kind, name, grading_scheme_id
     *
     * @throws ValidationException
     */
    public function handle(array $input): Exam
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $data = Validator::make(['name' => trim((string) ($input['name'] ?? ''))] + $input, [
            'term_id' => ['required', Rule::in(Term::query()->pluck('id')->all())],
            'level_id' => ['required', Rule::in(Level::query()->where('band', 'legacy')->pluck('id')->all())],
            'kind' => ['required', Rule::enum(ExamKind::class)],
            'name' => ['required', 'string', 'max:80', Rule::unique('exams', 'name')->where('tenant_id', Tenancy::current())->where('term_id', (string) ($input['term_id'] ?? ''))->where('level_id', (string) ($input['level_id'] ?? ''))],
            'grading_scheme_id' => ['required', Rule::in($this->schemes->withMeanGrade()->modelKeys())],
        ])->validate();

        return Exam::query()->create($data + ['created_by_user_id' => Auth::id()]);
    }
}
