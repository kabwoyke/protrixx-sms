<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Assessment\AssessmentAccess;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The page around the mark grid. It renders no learner data: the grid fetches that itself from the
 * sync API, which is what lets it carry on without a connection.
 */
#[Layout('layouts.app')]
class Marks extends Component
{
    #[Locked]
    public string $assessmentId = '';

    public function mount(string $assessment, AssessmentAccess $access): void
    {
        $this->assessmentId = $access->assessments()->whereKey($assessment)->firstOrFail()->id;
    }

    public function render(AssessmentAccess $access): View
    {
        $assessment = $access->assessments()->with(['allocation.subject', 'allocation.classGroup.level', 'allocation.classGroup.stream', 'scheme'])
            ->whereKey($this->assessmentId)->firstOrFail();

        return view('livewire.tenant.assessment.marks', [
            'assessment' => $assessment,
            'codes' => array_column((array) $assessment->scheme->definition['bands'], 'code'),
        ])->title($assessment->title);
    }
}
