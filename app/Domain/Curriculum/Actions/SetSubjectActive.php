<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\Subject;
use Illuminate\Support\Facades\Gate;

/** Subjects are switched off, never deleted: past classes and marks still name them. */
final class SetSubjectActive
{
    public function handle(Subject $subject, bool $active): void
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);

        $subject->fill(['is_active' => $active])->save();
    }
}
