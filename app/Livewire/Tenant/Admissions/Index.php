<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Admissions;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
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

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        abort_unless(Gate::allows(P::ADMISSIONS_MANAGE), 403);
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        abort_unless(Gate::allows(P::ADMISSIONS_MANAGE), 403);
        $status = ApplicationStatus::tryFrom($this->status);

        return view('livewire.tenant.admissions.index', [
            'applications' => AdmissionApplication::query()->with(['level', 'academicYear'])
                ->when($status !== null, fn ($q) => $q->where('status', $status))
                ->orderByDesc('applied_on')->orderByDesc('id')->paginate(25),
            'statuses' => ApplicationStatus::cases(),
        ])->title(__('ui.admissions.title'));
    }
}
