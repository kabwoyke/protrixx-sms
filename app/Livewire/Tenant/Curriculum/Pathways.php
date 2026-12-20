<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Curriculum;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Curriculum\Actions\SaveCombination;
use App\Domain\Curriculum\Actions\SetOfferedPathways;
use App\Domain\Curriculum\Models\OfferedPathway;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectCombination;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Pathways extends Component
{
    /** @var list<string> */
    public array $offered = [];

    public string $pathway = '';

    public string $name = '';

    /** @var list<string> */
    public array $subjectIds = [];

    #[Locked]
    public ?string $editingId = null;

    public bool $saved = false;

    public function mount(): void
    {
        $this->ensureView();
        $this->offered = array_values(OfferedPathway::query()->get()->map(fn (OfferedPathway $p): string => $p->pathway)->all());
    }

    public function saveOffered(SetOfferedPathways $set): void
    {
        $set->handle($this->offered);
        $this->saved = true;
    }

    public function save(SaveCombination $save): void
    {
        $this->resetErrorBag();
        $save->handle(
            ['pathway' => $this->pathway, 'name' => $this->name, 'subject_ids' => $this->subjectIds],
            $this->editingId === null ? null : $this->combination($this->editingId),
        );
        $this->cancel();
    }

    public function edit(string $combinationId): void
    {
        abort_unless(Gate::allows(P::CURRICULUM_MANAGE), 403);
        $combination = $this->combination($combinationId);
        $this->editingId = $combination->id;
        $this->pathway = $combination->pathway;
        $this->name = $combination->name;
        $this->subjectIds = array_values($combination->subjects->map(fn (Subject $s): string => $s->id)->all());
    }

    public function cancel(): void
    {
        $this->reset('pathway', 'name', 'subjectIds', 'editingId');
        $this->resetErrorBag();
    }

    public function setActive(string $combinationId, bool $active, SaveCombination $save): void
    {
        $save->setActive($this->combination($combinationId), $active);
    }

    public function render(): View
    {
        $this->ensureView();

        return view('livewire.tenant.curriculum.pathways', [
            'pathways' => (array) config('kenya.pathways'),
            'combinations' => SubjectCombination::query()->with('subjects')->orderBy('pathway')->orderBy('name')->get(),
            'subjects' => Subject::query()->where('band', 'senior')->where('is_active', true)->orderBy('name')->get(),
            'canManage' => Gate::allows(P::CURRICULUM_MANAGE),
        ])->title(__('ui.pathways.title'));
    }

    private function combination(string $id): SubjectCombination
    {
        return SubjectCombination::query()->findOrFail($id);
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::CURRICULUM_VIEW, P::CURRICULUM_MANAGE]), 403);
    }
}
