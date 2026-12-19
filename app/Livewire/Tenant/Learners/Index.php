<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Learners;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Contracts\View\View;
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

    public function mount(): void
    {
        abort_unless(Gate::allows(P::LEARNERS_VIEW), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $term = trim($this->search);

        return view('livewire.tenant.learners.index', [
            'learners' => app(VisibleLearners::class)->query()
                ->when($term !== '', function ($query) use ($term): void {
                    $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                    $query->where(fn ($q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('admission_no', 'like', $like));
                })
                ->orderBy('last_name')->orderBy('first_name')
                ->paginate(25),
            'canManage' => Gate::allows(P::LEARNERS_MANAGE),
        ])->title(__('ui.learners.title'));
    }
}
