<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Curriculum\Actions\ChooseSubjects;
use App\Domain\Curriculum\Models\OfferedPathway;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use App\Domain\Curriculum\Models\SubjectSelection;
use App\Domain\Curriculum\SelectionBand;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** A learner's subject choice and its history, on their page. */
class SubjectChoice extends Component
{
    #[Locked]
    public string $learnerId = '';

    public string $combinationId = '';

    /** @var list<string> */
    public array $subjectIds = [];

    public string $chosenOn = '';

    public string $reason = '';

    public function mount(string $learnerId): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $this->learnerId = app(VisibleLearners::class)->query()->findOrFail($learnerId)->id;
        $this->chosenOn = Clock::display(now())->toDateString();
    }

    public function save(ChooseSubjects $choose): void
    {
        $this->resetErrorBag();
        $choose->handle($this->learner(), [
            'combination_id' => $this->combinationId,
            'subject_ids' => $this->subjectIds,
            'chosen_on' => $this->chosenOn,
            'reason' => trim($this->reason),
        ]);
        $this->reset('combinationId', 'subjectIds', 'reason');
    }

    /** A move to another class can start or stop a choice. */
    #[On('learner-moved')]
    public function refreshClass(): void {}

    public function render(SelectionBand $bands): View
    {
        $learner = $this->learner();
        $band = $bands->for($learner);
        $canManage = Gate::allows(P::SELECTIONS_MANAGE);

        return view('livewire.tenant.learners.subject-choice', [
            'band' => $band,
            'history' => SubjectSelection::query()->with(['subjects', 'combination'])->where('learner_id', $learner->id)->latest('chosen_on')->latest('id')->get(),
            'combinations' => $band === 'senior' && $canManage
                ? SubjectCombination::query()->where('is_active', true)->whereIn('pathway', OfferedPathway::query()->pluck('pathway'))->orderBy('name')->get()
                : collect(),
            'groups' => $band === 'legacy' && $canManage
                ? Subject::query()->where('band', 'legacy')->where('is_active', true)->orderBy('name')->get()->groupBy(fn (Subject $s): string => (string) $s->subject_group)->sortKeys()
                : collect(),
            'canManage' => $canManage,
        ]);
    }

    private function learner(): Learner
    {
        return app(VisibleLearners::class)->query()->findOrFail($this->learnerId);
    }
}
