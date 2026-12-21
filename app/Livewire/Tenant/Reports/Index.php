<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Reports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Reports\Actions\GenerateReports;
use App\Domain\Reports\Actions\SaveSignOffImages;
use App\Domain\Reports\ReportAccess;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $classId = '';

    public string $termId = '';

    public string $examId = '';

    public ?TemporaryUploadedFile $signature = null;

    public ?TemporaryUploadedFile $stamp = null;

    public function mount(): void
    {
        $this->authorizeView();
    }

    public function updatedClassId(): void
    {
        $this->reset('termId', 'examId');
    }

    public function generate(GenerateReports $generate): void
    {
        Gate::authorize(P::REPORTS_MANAGE);
        $this->resetErrorBag();
        $this->validate(['classId' => ['required'], 'termId' => ['required']]);

        $run = $generate->handle(
            ClassGroup::query()->whereKey($this->classId)->firstOrFail(),
            Term::query()->whereKey($this->termId)->firstOrFail(),
            $this->examId === '' ? null : Exam::query()->whereKey($this->examId)->firstOrFail(),
        );

        $this->redirectRoute('reports.show', $run->id, navigate: true);
    }

    public function saveImages(SaveSignOffImages $save): void
    {
        Gate::authorize(P::REPORTS_SIGN);
        $save->handle($this->signature, $this->stamp);
        $this->reset('signature', 'stamp');
        session()->flash('status', __('ui.reports.images_saved'));
    }

    public function render(ReportAccess $access): View
    {
        $this->authorizeView();

        $canManage = Gate::allows(P::REPORTS_MANAGE);
        $classes = $canManage ? ClassGroup::query()->with(['level', 'stream', 'academicYear'])->get()
            ->sortBy(fn (ClassGroup $c): string => sprintf('%04d-%03d-%s', 9999 - $c->academicYear->year, $c->level->position, $c->displayName()))->values() : collect();
        $class = $classes->firstWhere('id', $this->classId);

        return view('livewire.tenant.reports.index', [
            'canManage' => $canManage,
            'canSign' => Gate::allows(P::REPORTS_SIGN),
            'classes' => $classes,
            'terms' => $class === null ? collect() : Term::query()->where('academic_year_id', $class->academic_year_id)->orderBy('number')->get(),
            'legacy' => $class?->level->band === 'legacy',
            'exams' => $class === null || $this->termId === '' ? collect() : Exam::query()->where('level_id', $class->level_id)->where('term_id', $this->termId)->orderBy('name')->get(),
            'runs' => $access->runs()->with(['classGroup.level', 'classGroup.stream', 'term.academicYear'])->withCount('reports')->orderByDesc('generated_at')->paginate(20),
        ])->title(__('ui.reports.title'));
    }

    private function authorizeView(): void
    {
        abort_unless(Gate::any([P::REPORTS_PREPARE, P::REPORTS_SIGN, P::REPORTS_MANAGE]), 403);
    }
}
