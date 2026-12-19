<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerMedicalNote;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Writes the learner's medical alerts (restricted). Checks the ability itself, so no caller can
 * forget. The audit row says THAT it changed, never what it says.
 */
final class SaveMedicalNote
{
    public function __construct(private readonly RecordAudit $audit) {}

    public function handle(Learner $learner, string $alerts): void
    {
        Gate::authorize(PermissionCatalogue::LEARNERS_MEDICAL);
        $alerts = trim(Validator::make(['alerts' => $alerts], ['alerts' => ['nullable', 'string', 'max:2000']])->validate()['alerts'] ?? '');

        if ($alerts === '') {
            LearnerMedicalNote::query()->where('learner_id', $learner->id)->delete();
            $this->audit->handle('learner.medical_cleared', $learner);

            return;
        }

        LearnerMedicalNote::query()->updateOrCreate(['learner_id' => $learner->id], ['alerts' => $alerts]);
        $this->audit->handle('learner.medical_updated', $learner);
    }
}
