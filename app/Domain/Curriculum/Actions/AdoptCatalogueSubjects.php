<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Curriculum\Models\CatalogueSubject;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\SchoolBands;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Copies catalogue subjects of one band into the school's list. Ones already there, by catalogue
 * entry or by name, are left as they are.
 */
final class AdoptCatalogueSubjects
{
    public function __construct(private readonly SchoolBands $bands) {}

    /**
     * @param  list<string>|null  $catalogueIds  null for every current subject of the band
     * @return int how many were added
     */
    public function handle(string $band, ?array $catalogueIds = null): int
    {
        Gate::authorize(PermissionCatalogue::CURRICULUM_MANAGE);
        abort_unless(in_array($band, $this->bands->all(), true), 404);

        return DB::transaction(function () use ($band, $catalogueIds): int {
            $added = 0;
            $entries = CatalogueSubject::query()->where('band', $band)->whereNull('retired_at')
                ->when($catalogueIds !== null, fn ($q) => $q->whereKey($catalogueIds))->orderBy('code')->get();

            foreach ($entries as $entry) {
                $mine = Subject::query()->where('catalogue_subject_id', $entry->id)
                    ->orWhere(fn ($q) => $q->where('curriculum', $entry->curriculum)->where('band', $band)->where('name', $entry->name));
                if ($mine->exists()) {
                    continue;
                }

                Subject::query()->create([
                    'curriculum' => $entry->curriculum, 'band' => $band, 'name' => $entry->name,
                    'catalogue_subject_id' => $entry->id, 'subject_group' => $entry->subject_group, 'pathway' => $entry->pathway,
                ]);
                $added++;
            }

            return $added;
        });
    }
}
