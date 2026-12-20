<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\OfferedPathway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Replaces the list of senior pathways the school offers. */
final class SetOfferedPathways
{
    /** @param list<string> $pathways */
    public function handle(array $pathways): void
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);
        Validator::make(['pathways' => $pathways], ['pathways.*' => ['distinct', Rule::in((array) config('kenya.pathways'))]])->validate();

        DB::transaction(function () use ($pathways): void {
            OfferedPathway::query()->whereNotIn('pathway', $pathways)->get()->each->delete();
            foreach ($pathways as $pathway) {
                OfferedPathway::query()->firstOrCreate(['pathway' => $pathway]);
            }
        });
    }
}
