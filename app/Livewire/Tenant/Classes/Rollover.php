<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Classes;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\BulkOperations\Actions\StartBulkOperation;
use App\Domain\BulkOperations\BulkOperationType;
use App\Domain\BulkOperations\Models\BulkOperation;
use App\Domain\Classes\Actions\CreateRolloverClasses;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\RolloverPlan;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Rollover extends Component
{
    public string $from = '';

    public string $to = '';

    public string $effectiveOn = '';

    /** The class whose learners are listed, so only one class is loaded at a time. */
    #[Locked]
    public ?string $openClass = null;

    /** @var array<string, string> learner id => "repeat" or "skip"; everyone else moves up */
    public array $exceptions = [];

    public function mount(): void
    {
        abort_unless(Gate::allows(P::LIFECYCLE_MANAGE), 403);

        $years = AcademicYear::query()->orderByDesc('year')->limit(2)->get();
        if ($years->count() === 2) {
            $this->from = $years[1]->id;
            $this->to = $years[0]->id;
            $this->effectiveOn = $years[1]->ends_on->toDateString();
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'from' || $property === 'to') {
            $this->reset('openClass', 'exceptions');
        }
    }

    public function toggle(string $classId): void
    {
        $this->openClass = $this->openClass === $classId ? null : $classId;
    }

    public function createClasses(CreateRolloverClasses $create): void
    {
        $this->resetErrorBag();
        $create->handle($this->year($this->from), $this->year($this->to));
    }

    public function run(StartBulkOperation $start): void
    {
        $this->resetErrorBag();
        $start->handle(BulkOperationType::Rollover, [
            'from' => $this->year($this->from),
            'to' => $this->year($this->to),
            'effective_on' => $this->effectiveOn,
            'exceptions' => array_filter($this->exceptions),
        ]);
        $this->reset('exceptions', 'openClass');
    }

    public function render(RolloverPlan $plan): View
    {
        abort_unless(Gate::allows(P::LIFECYCLE_MANAGE), 403);

        $ready = $this->from !== '' && $this->to !== '' && $this->from !== $this->to;
        $rows = $ready ? $plan->for($this->from, $this->to) : [];
        $counts = Enrolment::query()->where('status', 'active')->whereIn('class_group_id', array_map(fn (array $r): string => $r['class']->id, $rows))
            ->get(['class_group_id'])->countBy('class_group_id');

        return view('livewire.tenant.classes.rollover', [
            'operation' => BulkOperation::query()->where('type', BulkOperationType::Rollover)->latest('id')->first(),
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'rows' => $rows,
            'counts' => $counts,
            'learners' => $this->openClass === null ? new Collection : Enrolment::query()->with('learner')
                ->where('class_group_id', $this->openClass)->where('status', 'active')->get()
                ->sortBy(fn (Enrolment $e): string => $e->learner->last_name.' '.$e->learner->first_name),
            'missing' => collect($rows)->contains(fn (array $r): bool => $r['repeatIn'] === null || ($r['next'] !== null && $r['promoteTo'] === null)),
            'canCreate' => Gate::allows(P::CLASSES_MANAGE),
        ])->title(__('ui.rollover.title'));
    }

    private function year(string $id): string
    {
        return AcademicYear::query()->findOrFail($id)->id;
    }
}
