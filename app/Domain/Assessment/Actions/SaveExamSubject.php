<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\ExamSchemes;
use App\Domain\Assessment\Grading\ScaledDecimal;
use App\Domain\Assessment\Grading\SchemeValidator;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Curriculum\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Says how a subject of an exam is examined: its boundaries, its papers and how they combine, and
 * the role it plays in the mean grade. Papers cannot change once marks are in.
 */
final class SaveExamSubject
{
    public function __construct(
        private readonly ExamSchemes $schemes,
        private readonly GenerateExamAssessments $generate,
        private readonly RemoveExamSheets $remove,
    ) {}

    /**
     * @param  array<string, mixed>  $input  grading_scheme_id, method, exam_role, papers: list of {name, out_of, weight}
     *
     * @throws ValidationException
     */
    public function handle(Exam $exam, Subject $subject, array $input): ExamSubject
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $exam = Exam::query()->whereKey($exam->id)->firstOrFail();
        $subject = Subject::query()->where('curriculum', '844')->whereKey($subject->id)->firstOrFail();
        if ($exam->kind === ExamKind::Combined) {
            throw ValidationException::withMessages(['exam' => __('ui.exams.errors.combined_papers')]);
        }

        $weighted = ($input['method'] ?? null) === 'weighted';
        $data = Validator::make($input, [
            'grading_scheme_id' => ['required', Rule::in($this->schemes->all()->modelKeys())],
            'method' => ['required', Rule::in(['sum', 'weighted'])],
            'exam_role' => ['nullable', Rule::in(SchemeValidator::ROLES)],
            'papers' => ['required', 'array', 'list', 'min:1', 'max:6'],
            'papers.*.name' => ['required', 'string', 'max:30', 'distinct'],
            'papers.*.out_of' => ['required', 'integer', 'between:1,1000'],
            'papers.*.weight' => $weighted ? ['required', 'string', 'regex:/^[0-9]{1,3}(\.[0-9]{1,6})?$/'] : ['nullable'],
        ])->validate();

        $papers = [];
        $total = 0;
        foreach ($data['papers'] as $i => $paper) {
            $weight = $weighted ? (string) $paper['weight'] : null;
            if ($weight !== null) {
                $scaled = (int) ScaledDecimal::parse($weight);
                if ($scaled === 0) {
                    throw ValidationException::withMessages(['papers' => __('ui.exams.errors.weights')]);
                }
                $total += $scaled;
            }
            $papers[] = ['number' => $i + 1, 'name' => trim((string) $paper['name']), 'out_of' => (int) $paper['out_of'], 'weight' => $weight];
        }
        if ($weighted && $total !== 100 * ScaledDecimal::FACTOR) {
            throw ValidationException::withMessages(['papers' => __('ui.exams.errors.weights')]);
        }

        return DB::transaction(function () use ($exam, $subject, $data, $papers): ExamSubject {
            $role = ($data['exam_role'] ?? '') === '' ? null : $data['exam_role'];
            $subject->forceFill(['exam_role' => $role])->save();

            $row = ExamSubject::query()->where('exam_id', $exam->id)->where('subject_id', $subject->id)->first()
                ?? new ExamSubject(['exam_id' => $exam->id, 'subject_id' => $subject->id]);

            // Weights and the method only change the sum; the sheets hold the scheme, names and totals.
            $sheets = fn (array $list): array => array_map(fn (array $p): array => [$p['number'], $p['name'], $p['out_of']], $list);
            if ($row->exists && ($row->grading_scheme_id !== $data['grading_scheme_id'] || $sheets($row->papers) !== $sheets($papers))) {
                $this->remove->handle(Assessment::query()->where('exam_id', $exam->id)->whereIn('allocation_id', $subject->allocations()->select('id')));
            }

            $row->fill(['grading_scheme_id' => $data['grading_scheme_id'], 'method' => $data['method'], 'papers' => $papers])->save();
            $this->generate->handle($exam);

            return $row;
        });
    }
}
