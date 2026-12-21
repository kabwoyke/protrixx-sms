<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\ChangeAssessmentStatus;
use App\Domain\Assessment\Actions\CreateAssessment;
use App\Domain\Assessment\Actions\DeleteAssessment;
use App\Domain\Assessment\AssessmentAccess;
use App\Domain\Assessment\AssessmentType;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Curriculum\Models\CatalogueSubStrand;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Assessments extends Component
{
    #[Url]
    public string $term = '';

    #[Url]
    public string $allocation = '';

    public string $title = '';

    public string $type = 'end_term';

    public string $scheme = '';

    public string $outOf = '';

    public string $subStrand = '';

    /** Why an assessment is being unlocked, keyed by assessment. */
    /** @var array<string, string> */
    public array $reasons = [];

    public function mount(AssessmentAccess $access): void
    {
        $this->ensureAllowed();
        if ($this->allocation === '') {
            $this->allocation = (string) $access->allocations()->value('id');
        }
    }

    public function updatedAllocation(): void
    {
        $this->reset('term', 'title', 'subStrand');
        $this->resetErrorBag();
    }

    public function create(CreateAssessment $create): void
    {
        $this->resetErrorBag();
        $allocation = $this->currentAllocation();
        abort_if($allocation === null, 404);

        $type = AssessmentType::tryFrom($this->type);
        $create->handle($allocation, array_filter([
            'term_id' => $this->term,
            'grading_scheme_id' => $this->scheme,
            'type' => $this->type,
            'title' => $this->title,
            'out_of' => $type?->levelOnly() ? null : $this->outOf,
            'sub_strand_id' => $type === AssessmentType::Formative ? $this->subStrand : null,
        ], fn (?string $value): bool => $value !== null && $value !== ''));

        $this->reset('title', 'subStrand');
    }

    public function delete(string $assessmentId, DeleteAssessment $delete): void
    {
        $this->resetErrorBag();
        $delete->handle($this->assessment($assessmentId));
    }

    public function submit(string $assessmentId, ChangeAssessmentStatus $status): void
    {
        $this->resetErrorBag();
        $status->submit($this->assessment($assessmentId));
    }

    public function lock(string $assessmentId, ChangeAssessmentStatus $status): void
    {
        $this->resetErrorBag();
        $status->lock($this->assessment($assessmentId));
    }

    public function unlock(string $assessmentId, ChangeAssessmentStatus $status): void
    {
        $this->resetErrorBag();
        $status->unlock($this->assessment($assessmentId), (string) ($this->reasons[$assessmentId] ?? ''));
        unset($this->reasons[$assessmentId]);
    }

    private function assessment(string $id): Assessment
    {
        return app(AssessmentAccess::class)->assessments()->whereKey($id)->firstOrFail();
    }

    public function render(AssessmentAccess $access, CreateAssessment $create): View
    {
        $this->ensureAllowed();

        $allocations = $access->allocations()->with(['subject', 'classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])->get()
            ->sortBy(fn (SubjectAllocation $a): string => $a->classGroup->academicYear->year.' '.$a->classGroup->displayName().' '.$a->subject->name)->values();
        $current = $allocations->firstWhere('id', $this->allocation);

        $terms = $current === null ? collect() : Term::query()->where('academic_year_id', $current->classGroup->academic_year_id)->orderBy('number')->get();
        if ($current !== null && ! $terms->contains('id', $this->term)) {
            $this->term = (string) ($terms->first(fn (Term $t): bool => $t->ends_on->endOfDay()->isFuture())->id ?? $terms->last()?->id);
        }

        // The newest published version of each scheme.
        $schemes = GradingScheme::query()->whereNotNull('published_at')->orderByDesc('version')->get()->unique('family_id')->sortBy('name')->values();
        if ($this->scheme === '' && $schemes->count() === 1) {
            $this->scheme = $schemes->sole()->id;
        }

        $subStrandIds = $current === null ? [] : $create->subStrandIds($current);

        return view('livewire.tenant.assessment.assessments', [
            'allocations' => $allocations,
            'terms' => $terms,
            'schemes' => $schemes,
            'types' => AssessmentType::cases(),
            'subStrands' => CatalogueSubStrand::query()->whereIn('id', $subStrandIds)->orderBy('code')->get(),
            'assessments' => $current === null ? collect() : $access->assessments()->with(['scheme', 'subStrand'])
                ->where('allocation_id', $current->id)->where('term_id', $this->term)->orderBy('created_at')->orderBy('id')->get(),
            'canManage' => Gate::allows(P::ASSESSMENTS_MANAGE),
        ])->title(__('ui.assessments.title'));
    }

    private function currentAllocation(): ?SubjectAllocation
    {
        return app(AssessmentAccess::class)->allocations()->whereKey($this->allocation)->first();
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::any([P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE]), 403);
    }
}
