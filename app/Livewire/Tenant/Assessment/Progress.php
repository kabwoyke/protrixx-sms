<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\LearnerProgress;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Learners\Models\Learner;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** One learner's school marks across years, with an estimate under a published weighting. */
#[Layout('layouts.app')]
class Progress extends Component
{
    #[Locked]
    public string $learnerId = '';

    #[Url]
    public string $scheme = '';

    public function mount(string $learner): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $this->learnerId = Learner::query()->whereKey($learner)->firstOrFail()->id;
    }

    public function render(LearnerProgress $progress): View
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
        $learner = Learner::query()->findOrFail($this->learnerId);

        // The newest published version of each scheme that weighs national results.
        $schemes = GradingScheme::query()->whereNotNull('published_at')->orderByDesc('version')->get()->unique('family_id')
            ->filter(fn (GradingScheme $s): bool => isset($s->definition['inputs'], $s->definition['weighting']))->sortBy('name')->values();
        $current = $schemes->firstWhere('id', $this->scheme) ?? $schemes->first();

        return view('livewire.tenant.assessment.progress', [
            'learner' => $learner,
            'history' => $progress->history($learner->id),
            'schemes' => $schemes,
            'current' => $current,
            'estimate' => $current === null ? [] : $progress->estimate($learner->id, $current),
        ])->title(__('ui.national.progress'));
    }
}
