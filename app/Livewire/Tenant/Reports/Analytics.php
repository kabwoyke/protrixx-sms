<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Reports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Models\Level;
use App\Domain\Reports\Analytics as Figures;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Analytics extends Component
{
    #[Url]
    public string $levelId = '';

    #[Url]
    public string $termId = '';

    public function mount(): void
    {
        Gate::authorize(P::ANALYTICS_VIEW);
    }

    public function render(Figures $figures): View
    {
        Gate::authorize(P::ANALYTICS_VIEW);

        $levels = Level::query()->orderBy('position')->get();
        $terms = Term::query()->with('academicYear')->get()->sortByDesc(fn (Term $t): string => $t->academicYear->year.'-'.$t->number)->values();
        $level = $levels->firstWhere('id', $this->levelId);
        $term = $terms->firstWhere('id', $this->termId);

        return view('livewire.tenant.reports.analytics', [
            'levels' => $levels,
            'terms' => $terms,
            'figures' => $level !== null && $term !== null ? $figures->for($level, $term) : null,
        ])->title(__('ui.analytics.title'));
    }
}
