<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Classes;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Actions\ApplyLifecycle;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\LifecycleResult;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One class: who is in it, adding unplaced learners, and doing something to several at once. */
#[Layout('layouts.app')]
class Show extends Component
{
    #[Locked]
    public string $classId = '';

    /** @var list<string> learner ids ticked on the roster */
    public array $selected = [];

    /** @var list<string> learner ids ticked in the "add" list */
    public array $adding = [];

    public string $search = '';

    public string $action = '';

    public string $targetClassId = '';

    public string $effectiveOn = '';

    public string $note = '';

    /** @var list<string> */
    public array $outcome = [];

    public function mount(ClassGroup $classGroup): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $this->classId = $classGroup->id;
        $this->classGroup();
        $this->effectiveOn = Clock::display(now())->toDateString();
    }

    public function selectAll(): void
    {
        $this->selected = array_values(array_map(strval(...), $this->roster()->where('status', 'active')->pluck('learner_id')->all()));
    }

    public function enrol(ApplyLifecycle $apply): void
    {
        abort_unless(Gate::allows(P::LIFECYCLE_MANAGE), 403);
        $class = $this->classGroup();
        if ($this->adding === []) {
            $this->addError('adding', __('ui.lifecycle.choose_learners'));

            return;
        }

        $this->report($apply->handle(LifecycleAction::Enrol, $this->adding, $class->id, $this->effectiveOn));
        $this->reset('adding', 'search');
    }

    public function apply(ApplyLifecycle $apply): void
    {
        abort_unless(Gate::allows(P::LIFECYCLE_MANAGE), 403);
        $this->classGroup();
        $case = LifecycleAction::tryFrom($this->action);
        // Only learners in this class, whatever the browser sends.
        $ids = array_values(array_map(strval(...), $this->roster()->whereIn('learner_id', $this->selected)->pluck('learner_id')->all()));

        if ($case === null) {
            $this->addError('action', __('ui.lifecycle.choose_action'));

            return;
        }
        if ($ids === []) {
            $this->addError('selected', __('ui.lifecycle.choose_learners'));

            return;
        }

        $this->report($apply->handle($case, $ids, $this->targetClassId ?: null, $this->effectiveOn, $this->note));
        $this->reset('selected', 'action', 'targetClassId', 'note');
    }

    public function render(VisibleLearners $visible): View
    {
        $class = $this->classGroup();
        $canManage = Gate::allows(P::LIFECYCLE_MANAGE);
        $case = LifecycleAction::tryFrom($this->action);
        $term = trim($this->search);

        return view('livewire.tenant.classes.show', [
            'class' => $class,
            'roster' => $this->roster(),
            'canManage' => $canManage,
            'actions' => array_values(array_filter(LifecycleAction::cases(), fn (LifecycleAction $a): bool => ! in_array($a, [LifecycleAction::TransferIn], true))),
            'chosen' => $case,
            'classes' => $canManage && $case?->takesClass() === true
                ? ClassGroup::query()->with(['level', 'stream', 'academicYear'])->whereKeyNot($class->id)->get()->sortBy(fn (ClassGroup $c): string => sprintf('%04d%05d%s', 9999 - $c->academicYear->year, $c->level->position, $c->stream->name ?? ''))->values()
                : collect(),
            'unplaced' => $canManage ? $visible->query()->where('status', 'active')
                ->whereDoesntHave('enrolments', fn ($q) => $q->where('academic_year_id', $class->academic_year_id)->where('status', 'active'))
                ->when($term !== '', function ($query) use ($term): void {
                    $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                    $query->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('admission_no', 'like', $like));
                })
                ->orderBy('last_name')->orderBy('first_name')->limit(50)->get() : collect(),
        ])->title($class->displayName());
    }

    private function report(LifecycleResult $result): void
    {
        $this->resetErrorBag();
        $this->outcome = [__('ui.lifecycle.done', ['count' => $result->done])];
        foreach (Learner::query()->whereKey(array_keys($result->skipped))->orderBy('last_name')->get() as $learner) {
            $this->outcome[] = $learner->fullName().': '.__('ui.lifecycle.skipped.'.$result->skipped[$learner->id]);
        }
    }

    /** @return Collection<int, Enrolment> */
    private function roster(): Collection
    {
        return Enrolment::query()->with('learner')->where('class_group_id', $this->classId)->get()
            ->filter(fn (Enrolment $e): bool => $e->relationLoaded('learner') && $e->getRelation('learner') !== null)
            ->sortBy(fn (Enrolment $e): string => mb_strtolower($e->learner->last_name.' '.$e->learner->first_name))->values();
    }

    private function classGroup(): ClassGroup
    {
        return app(VisibleLearners::class)->classes()->with(['level', 'stream', 'academicYear'])->findOrFail($this->classId);
    }
}
