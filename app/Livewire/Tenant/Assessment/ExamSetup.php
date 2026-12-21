<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\DeleteExam;
use App\Domain\Assessment\Actions\GenerateExamAssessments;
use App\Domain\Assessment\Actions\RemoveExamSubject;
use App\Domain\Assessment\Actions\SaveExamComponents;
use App\Domain\Assessment\Actions\SaveExamSubject;
use App\Domain\Assessment\ExamKind;
use App\Domain\Assessment\ExamSchemes;
use App\Domain\Assessment\Grading\SchemeValidator;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Assessment\Models\ExamSubject;
use App\Domain\Curriculum\Models\Subject;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class ExamSetup extends Component
{
    #[Locked]
    public string $examId = '';

    /** The subject being set up. */
    #[Locked]
    public ?string $subjectId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** @var array<string, string> exam id => percentage */
    public array $percents = [];

    public function mount(string $exam): void
    {
        $this->ensureAllowed();
        $this->examId = Exam::query()->whereKey($exam)->firstOrFail()->id;
        $this->percents = array_column($this->exam()->components ?? [], 'percent', 'exam_id');
    }

    public function open(string $subjectId, ExamSchemes $schemes): void
    {
        $this->ensureAllowed();
        $this->resetErrorBag();
        $subject = $this->subject($subjectId);
        $row = ExamSubject::query()->where('exam_id', $this->examId)->where('subject_id', $subject->id)->first();

        $this->subjectId = $subject->id;
        $this->form = [
            'grading_scheme_id' => $row !== null ? $row->grading_scheme_id : $this->exam()->grading_scheme_id,
            'method' => $row !== null ? $row->method : 'sum',
            'exam_role' => (string) $subject->exam_role,
            'papers' => $row !== null
                ? array_map(fn (array $p): array => ['name' => $p['name'], 'out_of' => (string) $p['out_of'], 'weight' => (string) $p['weight']], $row->papers)
                : [['name' => __('ui.exams.paper', ['number' => 1]), 'out_of' => '100', 'weight' => '']],
        ];
    }

    public function addPaper(): void
    {
        $this->form['papers'][] = ['name' => __('ui.exams.paper', ['number' => count($this->form['papers']) + 1]), 'out_of' => '100', 'weight' => ''];
    }

    public function removePaper(int $index): void
    {
        unset($this->form['papers'][$index]);
        $this->form['papers'] = array_values($this->form['papers']);
    }

    public function saveSubject(SaveExamSubject $save): void
    {
        $this->ensureAllowed();
        $this->resetErrorBag();
        $before = $this->sheetCount();
        $save->handle($this->exam(), $this->subject((string) $this->subjectId), $this->form);
        $this->close();
        session()->flash('status', __('ui.exams.saved', ['count' => max(0, $this->sheetCount() - $before)]));
    }

    public function removeSubject(string $examSubjectId, RemoveExamSubject $remove): void
    {
        $this->resetErrorBag();
        $remove->handle(ExamSubject::query()->where('exam_id', $this->examId)->whereKey($examSubjectId)->firstOrFail());
        $this->close();
    }

    public function makeSheets(GenerateExamAssessments $generate): void
    {
        $this->resetErrorBag();
        session()->flash('status', __('ui.exams.made', ['count' => $generate->handle($this->exam())]));
    }

    public function saveComponents(SaveExamComponents $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->exam(), $this->percents);
        session()->flash('status', __('ui.exams.components_saved'));
    }

    public function delete(DeleteExam $delete): void
    {
        $this->resetErrorBag();
        $delete->handle($this->exam());

        $this->redirectRoute('exams.index', navigate: true);
    }

    public function close(): void
    {
        $this->reset('subjectId', 'form');
    }

    public function render(ExamSchemes $schemes, SaveExamComponents $components): View
    {
        $this->ensureAllowed();
        $exam = $this->exam();
        $combined = $exam->kind === ExamKind::Combined;

        return view('livewire.tenant.assessment.exam-setup', [
            'exam' => $exam,
            'combined' => $combined,
            'candidates' => $combined ? $components->candidates($exam) : collect(),
            'subjects' => $combined ? collect() : Subject::query()->where('curriculum', '844')->where('is_active', true)->orderBy('name')->get(),
            'chosen' => ExamSubject::query()->where('exam_id', $exam->id)->get()->keyBy('subject_id'),
            'schemes' => $schemes->all(),
            'roles' => SchemeValidator::ROLES,
            'sheets' => $this->sheetCount(),
        ])->title($exam->name);
    }

    private function sheetCount(): int
    {
        return Assessment::query()->where('exam_id', $this->examId)->count();
    }

    private function exam(): Exam
    {
        return Exam::query()->with(['term.academicYear', 'level'])->whereKey($this->examId)->firstOrFail();
    }

    private function subject(string $id): Subject
    {
        return Subject::query()->where('curriculum', '844')->whereKey($id)->firstOrFail();
    }

    private function ensureAllowed(): void
    {
        abort_unless(Gate::allows(P::ASSESSMENTS_MANAGE), 403);
    }
}
