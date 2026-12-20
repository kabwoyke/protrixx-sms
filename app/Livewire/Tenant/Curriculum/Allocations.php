<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Curriculum;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Actions\SaveClassAllocations;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Curriculum\Teachers;
use App\Domain\Curriculum\Workload;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Allocations extends Component
{
    #[Url]
    public string $year = '';

    #[Url]
    public string $class = '';

    #[Url]
    public string $view = 'class';

    /** @var array<string, array{teacher: string, lessons: string, block: string}> by subject id */
    public array $rows = [];

    public bool $saved = false;

    public function mount(): void
    {
        $this->ensureView();
        $years = AcademicYear::query()->orderByDesc('year')->get();
        $this->year = $years->firstWhere('id', $this->year)->id
            ?? $years->firstWhere('year', (int) now()->year)->id
            ?? $years->first()->id ?? '';
        $this->loadRows();
    }

    public function updatedYear(): void
    {
        $this->class = '';
        $this->loadRows();
    }

    public function updatedClass(): void
    {
        $this->loadRows();
    }

    public function save(SaveClassAllocations $save): void
    {
        $this->resetErrorBag();
        $class = $this->classGroup();
        abort_if($class === null, 404);

        $save->handle($class, $this->rows);
        $this->loadRows();
        $this->saved = true;
    }

    public function render(Teachers $teachers, Workload $workload): View
    {
        $this->ensureView();
        $class = $this->classGroup();

        return view('livewire.tenant.curriculum.allocations', [
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'classes' => $this->classes()->get()->sortBy(fn (ClassGroup $c): string => sprintf('%05d%s', $c->level->position, $c->stream->name ?? ''))->values(),
            'selected' => $class,
            'subjects' => $class === null ? collect() : $this->subjects($class),
            'teachers' => $teachers->all(),
            'workload' => $this->view === 'workload' ? $workload->for($this->year) : collect(),
            'canManage' => Gate::allows(P::ALLOCATIONS_MANAGE),
        ])->title(__('ui.allocations.title'));
    }

    private function loadRows(): void
    {
        $this->saved = false;
        $this->rows = [];
        $class = $this->classGroup();
        if ($class === null) {
            $this->class = '';

            return;
        }

        $current = SubjectAllocation::query()->where('class_group_id', $class->id)->get()->keyBy('subject_id');
        foreach ($this->subjects($class) as $subject) {
            $allocation = $current->get($subject->id);
            $this->rows[$subject->id] = [
                'teacher' => (string) $allocation?->teacher_membership_id,
                'lessons' => (string) $allocation?->lessons_per_week,
                'block' => (string) $allocation?->block,
            ];
        }
    }

    /** @return Builder<ClassGroup> */
    private function classes()
    {
        return ClassGroup::query()->with(['level', 'stream'])->where('academic_year_id', $this->year);
    }

    private function classGroup(): ?ClassGroup
    {
        return $this->class === '' ? null : $this->classes()->find($this->class);
    }

    /**
     * The class's level group: subjects switched off stay listed while the class still has them.
     *
     * @return Collection<int, Subject>
     */
    private function subjects(ClassGroup $class)
    {
        return Subject::query()->where('band', $class->level->band)
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', SubjectAllocation::query()->where('class_group_id', $class->id)->pluck('subject_id')))
            ->orderBy('name')->get();
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::ALLOCATIONS_MANAGE, P::CURRICULUM_VIEW]), 403);
    }
}
