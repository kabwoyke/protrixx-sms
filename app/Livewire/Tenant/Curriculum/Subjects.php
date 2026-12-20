<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Curriculum;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Curriculum\Actions\AdoptCatalogueSubjects;
use App\Domain\Curriculum\Actions\SaveSubject;
use App\Domain\Curriculum\Actions\SetSubjectActive;
use App\Domain\Curriculum\Models\CatalogueSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\SchoolBands;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Subjects extends Component
{
    #[Url]
    public string $band = '';

    public string $name = '';

    public string $group = '';

    public string $pathway = '';

    #[Locked]
    public ?string $editingId = null;

    /** The subject whose strands are shown. */
    #[Locked]
    public ?string $openId = null;

    public function mount(SchoolBands $bands): void
    {
        $this->ensureView();
        $this->band = in_array($this->band, $bands->all(), true) ? $this->band : ($bands->all()[0] ?? '');
    }

    public function updatedBand(): void
    {
        $this->cancel();
        $this->openId = null;
    }

    public function adopt(AdoptCatalogueSubjects $adopt): void
    {
        $adopt->handle($this->band);
    }

    public function save(SaveSubject $save): void
    {
        $this->resetErrorBag();
        $save->handle(
            ['band' => $this->band, 'name' => $this->name, 'subject_group' => $this->group, 'pathway' => $this->pathway],
            $this->editingId === null ? null : $this->subject($this->editingId),
        );
        $this->cancel();
    }

    public function edit(string $subjectId): void
    {
        abort_unless(Gate::allows(P::CURRICULUM_MANAGE), 403);
        $subject = $this->subject($subjectId);
        $this->editingId = $subject->id;
        $this->name = $subject->name;
        $this->group = (string) $subject->subject_group;
        $this->pathway = (string) $subject->pathway;
    }

    public function cancel(): void
    {
        $this->reset('name', 'group', 'pathway', 'editingId');
        $this->resetErrorBag();
    }

    public function setActive(string $subjectId, bool $active, SetSubjectActive $set): void
    {
        $set->handle($this->subject($subjectId), $active);
    }

    public function toggle(string $subjectId): void
    {
        $this->ensureView();
        $this->openId = $this->openId === $subjectId ? null : $subjectId;
    }

    public function render(SchoolBands $bands): View
    {
        $this->ensureView();
        $subjects = Subject::query()->with('catalogueSubject')->where('band', $this->band)->orderByDesc('is_active')->orderBy('name')->get();
        $open = $this->openId === null ? null : $subjects->firstWhere('id', $this->openId);

        return view('livewire.tenant.curriculum.subjects', [
            'bands' => $bands->all(),
            'subjects' => $subjects,
            'available' => CatalogueSubject::query()->where('band', $this->band)->whereNull('retired_at')
                ->whereNotIn('id', $subjects->pluck('catalogue_subject_id')->filter()->all())->count(),
            'strands' => $open?->catalogueSubject?->strands()->with('subStrands.outcomes')->get(),
            'pathways' => (array) config('kenya.pathways'),
            'canManage' => Gate::allows(P::CURRICULUM_MANAGE),
        ])->title(__('ui.subjects.title'));
    }

    private function subject(string $id): Subject
    {
        return Subject::query()->findOrFail($id);
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::CURRICULUM_VIEW, P::CURRICULUM_MANAGE]), 403);
    }
}
