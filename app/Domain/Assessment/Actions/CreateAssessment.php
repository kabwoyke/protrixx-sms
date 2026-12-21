<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\CatalogueSubStrand;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sets up an assessment for a subject the person may enter marks for, pinned to a published
 * grading scheme version.
 */
final class CreateAssessment
{
    public function __construct(private readonly AssessmentAccess $access) {}

    /**
     * @param  array<string, mixed>  $input  term_id, grading_scheme_id, type, title, out_of, sub_strand_id
     *
     * @throws ValidationException
     */
    public function handle(SubjectAllocation $allocation, array $input): Assessment
    {
        $allocation = $this->access->allocations()->with(['classGroup', 'subject'])->whereKey($allocation->id)->firstOrFail();

        $type = AssessmentType::tryFrom((string) ($input['type'] ?? ''));
        $subStrands = $type === AssessmentType::Formative ? $this->subStrandIds($allocation) : [];

        $data = Validator::make(['title' => trim((string) ($input['title'] ?? ''))] + $input, [
            'term_id' => ['required', Rule::in(Term::query()->where('academic_year_id', $allocation->classGroup->academic_year_id)->pluck('id')->all())],
            'grading_scheme_id' => ['required', Rule::in(GradingScheme::query()->whereNotNull('published_at')->pluck('id')->all())],
            'type' => ['required', Rule::enum(AssessmentType::class)],
            'title' => ['required', 'string', 'max:120', Rule::unique('assessments', 'title')->where('tenant_id', Tenancy::current())->where('allocation_id', $allocation->id)->where('term_id', (string) ($input['term_id'] ?? ''))],
            'out_of' => $type?->levelOnly() ? ['prohibited'] : ['nullable', 'integer', 'between:1,1000'],
            'sub_strand_id' => $subStrands === [] ? ['prohibited'] : ['required', Rule::in($subStrands)],
        ])->validate();

        return Assessment::query()->create([
            'allocation_id' => $allocation->id,
            'term_id' => $data['term_id'],
            'grading_scheme_id' => $data['grading_scheme_id'],
            'type' => $data['type'],
            'title' => $data['title'],
            'out_of' => isset($data['out_of']) ? (int) $data['out_of'] : null,
            'sub_strand_id' => $data['sub_strand_id'] ?? null,
            'created_by_user_id' => Auth::id(),
        ]);
    }

    /** @return list<string> the sub-strands of the allocation's subject, empty for a school's own subject */
    public function subStrandIds(SubjectAllocation $allocation): array
    {
        $catalogueId = $allocation->subject->catalogue_subject_id;

        return $catalogueId === null ? [] : array_values(CatalogueSubStrand::query()
            ->join('catalogue_strands', 'catalogue_strands.id', '=', 'catalogue_sub_strands.strand_id')
            ->where('catalogue_strands.subject_id', $catalogueId)
            ->whereNull('catalogue_sub_strands.retired_at')->whereNull('catalogue_strands.retired_at')
            ->pluck('catalogue_sub_strands.id')->map(fn (mixed $id): string => (string) $id)->all());
    }
}
