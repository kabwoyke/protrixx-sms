<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Timetable;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Curriculum\Teachers;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Actions\PlaceLesson;
use App\Domain\Timetable\Models\Period;
use App\Domain\Timetable\Models\Room;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Domain\Timetable\TimetableView;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** One class's week: place, move and remove lessons by dragging or by picking and clicking. */
#[Layout('layouts.app')]
class Editor extends Component
{
    #[Url]
    public string $term = '';

    #[Url]
    public string $class = '';

    /** The room given to newly placed lessons. */
    public string $room = '';

    public function mount(): void
    {
        $this->ensureView();
        $terms = $this->terms();
        $today = Clock::display(now())->toDateString();
        $this->term = $terms->firstWhere('id', $this->term)->id
            ?? $terms->first(fn (Term $t): bool => $t->starts_on->toDateString() <= $today && $t->ends_on->toDateString() >= $today)->id
            ?? $terms->first()->id ?? '';
    }

    public function updatedTerm(): void
    {
        $this->class = '';
        $this->resetErrorBag();
    }

    public function place(string $allocationId, int $day, string $periodId, PlaceLesson $place): void
    {
        $this->resetErrorBag();
        $place->handle(
            $this->selectedTerm(),
            SubjectAllocation::query()->where('class_group_id', $this->class)->findOrFail($allocationId),
            $day,
            Period::query()->findOrFail($periodId),
            $this->room === '' ? null : Room::query()->findOrFail($this->room),
        );
    }

    public function move(string $lessonId, int $day, string $periodId, PlaceLesson $place): void
    {
        $this->resetErrorBag();
        $lesson = $this->lesson($lessonId);
        $place->handle($this->selectedTerm(), $lesson->allocation, $day, Period::query()->findOrFail($periodId), $lesson->room, $lesson);
    }

    public function changeRoom(string $lessonId, string $roomId, PlaceLesson $place): void
    {
        $this->resetErrorBag();
        $lesson = $this->lesson($lessonId);
        $place->handle($this->selectedTerm(), $lesson->allocation, $lesson->day, Period::query()->findOrFail($lesson->period_id), $roomId === '' ? null : Room::query()->findOrFail($roomId), $lesson);
    }

    public function remove(string $lessonId, PlaceLesson $place): void
    {
        $this->resetErrorBag();
        $place->remove($this->lesson($lessonId));
    }

    public function render(TimetableView $view, Teachers $teachers): View
    {
        $this->ensureView();
        $term = $this->term === '' ? null : Term::query()->find($this->term);
        $classes = $term === null ? collect() : ClassGroup::query()->with(['level', 'stream'])->where('academic_year_id', $term->academic_year_id)->get()
            ->sortBy(fn (ClassGroup $c): string => sprintf('%05d%s', $c->level->position, $c->stream->name ?? ''))->values();
        $selected = $classes->firstWhere('id', $this->class);
        $grid = $term !== null && $selected !== null ? $view->for($term, 'class_group_id', $selected->id) : null;

        return view('livewire.tenant.timetable.editor', [
            'terms' => $this->terms(),
            'selectedTerm' => $term,
            'classes' => $classes,
            'selected' => $selected,
            'grid' => $grid,
            'allocations' => $selected === null ? collect() : SubjectAllocation::query()->with(['subject', 'teacher.user'])->where('class_group_id', $selected->id)->get()->sortBy('subject.name')->values(),
            'placed' => $grid === null ? collect() : $grid['lessons']->flatten(1)->countBy('allocation_id'),
            'rooms' => Room::query()->orderBy('name')->get(),
            'teachers' => $teachers->all(),
            'canManage' => Gate::allows(P::TIMETABLE_MANAGE),
        ])->title(__('ui.timetable.title'));
    }

    /** @return Collection<int, Term> newest year first */
    private function terms()
    {
        return Term::query()->with('academicYear')->get()
            ->sortBy(fn (Term $t): int => -($t->academicYear->year * 10) + $t->number)->values();
    }

    private function selectedTerm(): Term
    {
        return Term::query()->findOrFail($this->term);
    }

    /** A lesson of the class and term on screen, whatever the browser sends. */
    private function lesson(string $id): TimetableLesson
    {
        return TimetableLesson::query()->with(['allocation', 'room'])->where('term_id', $this->term)->where('class_group_id', $this->class)->findOrFail($id);
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::TIMETABLE_VIEW, P::TIMETABLE_MANAGE]), 403);
    }
}
