<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Learners\Actions\DeleteSavedView;
use App\Domain\Learners\Actions\SaveView;
use App\Domain\Learners\LearnerSearch;
use App\Domain\Learners\Models\SavedView;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $class = '';

    #[Url]
    public string $level = '';

    #[Url]
    public string $gender = '';

    public string $viewName = '';

    public function mount(): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || in_array($property, LearnerSearch::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', ...LearnerSearch::FILTERS);
        $this->resetPage();
    }

    public function saveView(SaveView $save): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $save->handle($this->viewName, ['search' => $this->search] + $this->filters());
        $this->reset('viewName');
    }

    public function applyView(string $viewId): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $filters = $this->ownViews()->findOrFail($viewId)->filters;
        $this->clearFilters();

        foreach (['search', ...LearnerSearch::FILTERS] as $key) {
            $this->{$key} = (string) ($filters[$key] ?? '');
        }
    }

    public function deleteView(string $viewId, DeleteSavedView $delete): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
        $delete->handle($this->ownViews()->findOrFail($viewId));
    }

    public function render(LearnerSearch $search, VisibleLearners $visible): View
    {
        $classes = $visible->classes()->with(['level', 'stream', 'academicYear'])->get()
            ->sortBy(fn (ClassGroup $c): string => sprintf('%04d%05d%s', 9999 - $c->academicYear->year, $c->level->position, $c->stream->name ?? ''))->values();

        return view('livewire.tenant.learners.index', [
            'learners' => $search->paginate($this->search, $this->filters()),
            'canManage' => Gate::allows(P::LEARNERS_MANAGE),
            'classes' => $classes,
            'levels' => Level::query()->orderBy('position')->get(),
            'views' => $this->ownViews()->orderBy('name')->get(),
            'filtered' => trim($this->search) !== '' || array_filter($this->filters()) !== [],
        ])->title(__('ui.learners.title'));
    }

    /** @return array<string, string> */
    private function filters(): array
    {
        return ['status' => $this->status, 'class' => $this->class, 'level' => $this->level, 'gender' => $this->gender];
    }

    /** @return Builder<SavedView> */
    private function ownViews(): Builder
    {
        return SavedView::query()->where('user_id', Auth::id())->where('context', SaveView::CONTEXT);
    }
}
