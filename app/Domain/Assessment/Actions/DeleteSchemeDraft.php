<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\GradingScheme;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class DeleteSchemeDraft
{
    /**
     * @throws ValidationException
     */
    public function handle(GradingScheme $scheme): void
    {
        Gate::authorize(PermissionCatalogue::GRADING_MANAGE);

        if ($scheme->isPublished()) {
            throw ValidationException::withMessages(['scheme' => __('ui.grading.errors.published')]);
        }

        $scheme->delete();
    }
}
