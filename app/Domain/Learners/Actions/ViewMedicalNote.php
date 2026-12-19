<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerMedicalNote;
use Illuminate\Support\Facades\Gate;

/** The only way medical alerts are read. Needs learners:medical and logs every read. */
final class ViewMedicalNote
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(Learner $learner): ?string
    {
        Gate::authorize(PermissionCatalogue::LEARNERS_MEDICAL);
        $this->audit->handle('learner.medical_viewed', $learner);

        return LearnerMedicalNote::query()->where('learner_id', $learner->id)->first()?->alerts;
    }
}
