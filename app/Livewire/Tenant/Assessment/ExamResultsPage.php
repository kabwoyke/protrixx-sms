<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\ResultsVisibility;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class ExamResultsPage extends Component
{
    #[Locked]
    public string $examId = '';

    #[Url(as: 'class')]
    public string $classId = '';

    /** An earlier exam of the same form to measure the change against. */
    #[Url]
    public string $compare = '';

    public string $search = '';

    public function mount(string $exam): void
    {
        $this->ensureAllowed();
        $this->examId = Exam::query()->whereKey($exam)->firstOrFail()->id;
    }

    public function render(ExamResults $results, ResultsVisibility $visibility): View
    {
        $this->ensureAllowed();
        $exam = Exam::query()->with(['term.academicYear', 'level'])->whereKey($this->examId)->firstOrFail();
        $others = Exam::query()->with('term.academicYear')->where('level_id', $exam->level_id)->whereKeyNot($exam->id)->orderByDesc('created_at')->get();
        $previous = $others->firstWhere('id', $this->compare);

        $data = $visibility->narrow($results->for($exam, $previous));
        $search = mb_strtolower(trim($this->search));
        $rows = collect($data['rows'])
            ->when($this->classId !== '', fn ($rows) => $rows->where('class_id', $this->classId))
            ->when($search !== '', fn ($rows) => $rows->filter(fn (array $r): bool => str_contains(mb_strtolower($r['name'].' '.$r['admission_no']), $search)))
            ->sortBy([fn (array $a, array $b): int => ($a['form_position'] ?? PHP_INT_MAX) <=> ($b['form_position'] ?? PHP_INT_MAX), fn (array $a, array $b): int => $a['name'] <=> $b['name']])
            ->values();

        return view('livewire.tenant.assessment.exam-results', [
            'exam' => $exam,
            'others' => $others,
            'data' => $data,
            'rows' => $rows,
            'canManage' => Gate::allows(P::ASSESSMENTS_MANAGE),
        ])->title($exam->name);
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::any([P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE]), 403);
    }
}
