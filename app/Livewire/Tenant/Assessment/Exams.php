<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\CreateExam;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\ExamSchemes;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Classes\Models\Level;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Exams extends Component
{
    public string $term = '';

    public string $level = '';

    public string $kind = 'end_term';

    public string $name = '';

    public string $scheme = '';

    public function mount(): void
    {
        $this->ensureAllowed();
    }

    public function create(CreateExam $create): void
    {
        $this->ensureAllowed();
        $this->resetErrorBag();
        $exam = $create->handle(['term_id' => $this->term, 'level_id' => $this->level, 'kind' => $this->kind, 'name' => $this->name, 'grading_scheme_id' => $this->scheme]);

        $this->redirectRoute('exams.show', ['exam' => $exam->id], navigate: true);
    }

    public function render(ExamSchemes $schemes): View
    {
        $this->ensureAllowed();

        $levels = Level::query()->where('band', 'legacy')->orderByDesc('position')->get();
        $terms = Term::query()->with('academicYear')->get()->sortByDesc(fn (Term $t): string => $t->academicYear->year.$t->number)->values();
        $meanSchemes = $schemes->withMeanGrade();

        if ($this->level === '' && $levels->isNotEmpty()) {
            $this->level = $levels->first()->id;
        }
        if ($this->term === '' && $terms->isNotEmpty()) {
            $this->term = ($terms->first(fn (Term $t): bool => $t->starts_on->isPast() && $t->ends_on->endOfDay()->isFuture()) ?? $terms->first())->id;
        }
        if ($this->scheme === '' && $meanSchemes->count() === 1) {
            $this->scheme = $meanSchemes->sole()->id;
        }

        return view('livewire.tenant.assessment.exams', [
            'levels' => $levels,
            'terms' => $terms,
            'schemes' => $meanSchemes,
            'kinds' => ExamKind::cases(),
            'exams' => Exam::query()->with(['term.academicYear', 'level'])->orderByDesc('created_at')->orderByDesc('id')->get(),
        ])->title(__('ui.exams.title'));
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::allows(P::ASSESSMENTS_MANAGE), 403);
    }
}
