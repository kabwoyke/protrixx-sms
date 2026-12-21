<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\ImportNationalResults;
use App\Domain\Assessment\Actions\SaveNationalResults;
use App\Domain\Assessment\Models\NationalResult;
use App\Domain\Assessment\NationalExam;
use App\Domain\Learners\Models\Learner;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class NationalResults extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url]
    public string $search = '';

    /** @var array<string, string> */
    public array $form = ['admission_no' => '', 'exam' => 'kpsea', 'year' => '', 'subject' => '', 'level' => '', 'score' => ''];

    public ?TemporaryUploadedFile $file = null;

    /** @var list<array{row: int, admission_no: string, subject: string, status: string, error: string}> shown only */
    public array $report = [];

    public bool $imported = false;

    public function mount(): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $this->form['year'] = (string) now()->year;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFile(): void
    {
        $this->reset('report', 'imported');
    }

    public function save(SaveNationalResults $save): void
    {
        $this->resetErrorBag();
        $row = array_map(fn ($value): string => (string) $value, array_intersect_key($this->form, array_flip(SaveNationalResults::COLUMNS)));
        $result = $save->handle([1 => $row + array_fill_keys(SaveNationalResults::COLUMNS, '')], false)[0];

        if ($result['status'] === 'error') {
            $this->addError('form', $result['error']);

            return;
        }

        // Keep the learner, exam and year: the next line on the same slip is another subject.
        $this->form = ['subject' => '', 'level' => '', 'score' => ''] + $this->form;
        session()->flash('status', __('ui.national.saved'));
    }

    public function delete(string $resultId, SaveNationalResults $save): void
    {
        $save->delete(NationalResult::query()->findOrFail($resultId));
    }

    public function check(ImportNationalResults $import): void
    {
        $this->run($import, true);
    }

    public function import(ImportNationalResults $import): void
    {
        $this->run($import, false);
    }

    public function render(): View
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $search = trim($this->search);

        return view('livewire.tenant.assessment.national-results', [
            'exams' => NationalExam::cases(),
            'results' => NationalResult::query()->with('learner')
                ->when($search !== '', fn (Builder $q) => $q->whereIn('learner_id', Learner::query()
                    ->where(fn (Builder $l) => $l->where('admission_no', $search)->orWhere('first_name', 'like', addcslashes($search, '%_\\').'%')->orWhere('last_name', 'like', addcslashes($search, '%_\\').'%'))
                    ->select('id')))
                ->orderByDesc('year')->orderBy('learner_id')->orderBy('exam')->orderBy('subject')->paginate(30),
        ])->title(__('ui.national.title'));
    }

    private function run(ImportNationalResults $import, bool $dryRun): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $this->resetErrorBag();
        $this->validate(['file' => ['required']]);
        if ($this->file === null) {
            return;
        }

        $this->report = $import->handle($this->file, $dryRun);
        $this->imported = ! $dryRun;
    }
}
