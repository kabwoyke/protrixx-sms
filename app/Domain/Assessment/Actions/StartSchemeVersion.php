<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\GradingScheme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** A new draft version copied from the newest one. An unpublished draft is returned as it is. */
final class StartSchemeVersion
{
    public function handle(GradingScheme $scheme): GradingScheme
    {
        Gate::authorize(PermissionCatalogue::GRADING_MANAGE);

        return DB::transaction(function () use ($scheme): GradingScheme {
            $newest = GradingScheme::query()->where('family_id', $scheme->family_id)->orderByDesc('version')->lockForUpdate()->firstOrFail();

            if (! $newest->isPublished()) {
                return $newest;
            }

            $version = $newest->version + 1;

            return GradingScheme::query()->create([
                'family_id' => $newest->family_id,
                'version' => $version,
                'name' => $newest->name,
                'template_id' => $newest->template_id,
                'definition' => array_merge($newest->definition, ['version' => $version, 'status' => 'draft']),
            ]);
        });
    }
}
