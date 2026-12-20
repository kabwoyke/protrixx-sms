<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Actions\ApplyLifecycle;
use App\Domain\Classes\LifecycleAction;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A learner's current class, what has happened to them, and the next step. */
class Lifecycle extends Component
{
    #[Locked]
    public string $learnerId = '';

    public string $action = '';

    public string $targetClassId = '';

    public string $effectiveOn = '';

    public string $note = '';

    public string $outcome = '';

    public function mount(string $learnerId): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $this->learnerId = app(VisibleLearners::class)->query()->findOrFail($learnerId)->id;
        $this->effectiveOn = Clock::display(now())->toDateString();
    }

    public function apply(ApplyLifecycle $apply): void
    {
        abort_unless(Gate::allows(P::LIFECYCLE_MANAGE), 403);
        $case = LifecycleAction::tryFrom($this->action);
        if ($case === null) {
            $this->addError('action', __('ui.lifecycle.choose_action'));

            return;
        }

        $result = $apply->handle($case, [$this->learner()->id], $this->targetClassId ?: null, $this->effectiveOn, $this->note);
        $reason = array_values($result->skipped)[0] ?? null;
        $this->outcome = $reason === null ? __('ui.lifecycle.done', ['count' => $result->done]) : __('ui.lifecycle.skipped_title').' '.__('ui.lifecycle.skipped.'.$reason);
        $this->dispatch('learner-moved');
        $this->reset('action', 'targetClassId', 'note');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $learner = $this->learner();
        $canManage = Gate::allows(P::LIFECYCLE_MANAGE);
        $case = LifecycleAction::tryFrom($this->action);
        $away = in_array($learner->status, ['transferred', 'withdrawn'], true);

        return view('livewire.tenant.learners.lifecycle', [
            'canManage' => $canManage,
            'current' => Enrolment::query()->with(['classGroup.level', 'classGroup.stream', 'classGroup.academicYear'])
                ->where('learner_id', $learner->id)->where('status', 'active')->get()
                ->sortByDesc(fn (Enrolment $e): int => $e->classGroup->academicYear->year)->first(),
            'history' => LearnerStatusHistory::query()->with(['fromClass.level', 'fromClass.stream', 'fromClass.academicYear', 'toClass.level', 'toClass.stream', 'toClass.academicYear'])
                ->where('learner_id', $learner->id)->orderByDesc('created_at')->orderByDesc('id')->get(),
            'actions' => match (true) {
                $learner->status === 'active' => array_values(array_filter(LifecycleAction::cases(), fn (LifecycleAction $a): bool => $a !== LifecycleAction::TransferIn)),
                $away => [LifecycleAction::TransferIn],
                default => [],
            },
            'selected' => $case,
            'classes' => $canManage && $case?->takesClass() === true
                ? ClassGroup::query()->with(['level', 'stream', 'academicYear'])->get()->sortBy(fn (ClassGroup $c): string => sprintf('%04d%05d%s', 9999 - $c->academicYear->year, $c->level->position, $c->stream->name ?? ''))->values()
                : collect(),
        ]);
    }

    private function learner(): Learner
    {
        return app(VisibleLearners::class)->query()->findOrFail($this->learnerId);
    }
}
