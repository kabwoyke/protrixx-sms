<?php

declare(strict_types=1);

namespace App\Domain\Curriculum\Actions;

use App\Domain\Curriculum\CatalogueFile;
use App\Domain\Curriculum\Models\CatalogueSubject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Brings the catalogue in line with the files: real curriculum designs from docs/reference/kicd,
 * and a stub for each curriculum and band that has none. All or nothing, safe to repeat, and it
 * retires what a file no longer lists instead of deleting it.
 */
final class LoadCatalogue
{
    /**
     * @return array{files: int, subjects: int, stubs: list<string>}
     *
     * @throws RuntimeException
     */
    public function handle(?string $referenceDirectory = null, ?string $stubDirectory = null): array
    {
        $files = [];
        foreach ([[$referenceDirectory ?? base_path('docs/reference/kicd'), false], [$stubDirectory ?? database_path('curriculum/stubs'), true]] as [$directory, $isStubFolder]) {
            $covered = array_keys($files);
            foreach (glob($directory.'/*.json') ?: [] as $path) {
                $file = CatalogueFile::read($path, $isStubFolder);
                $key = $file->curriculum.'/'.$file->band;

                // A real file always wins over the stub for its band.
                if (in_array($key, $covered, true)) {
                    continue;
                }
                if (isset($files[$key])) {
                    throw new RuntimeException("Two files describe {$key}: keep one.");
                }
                $files[$key] = $file;
            }
        }

        $subjects = DB::transaction(fn (): int => array_sum(array_map($this->load(...), $files)));

        return [
            'files' => count($files),
            'subjects' => $subjects,
            'stubs' => array_keys(array_filter($files, fn (CatalogueFile $f): bool => $f->isStub)),
        ];
    }

    private function load(CatalogueFile $file): int
    {
        $kept = [];
        foreach ($file->subjects as $entry) {
            $subject = CatalogueSubject::query()->updateOrCreate(
                ['curriculum' => $file->curriculum, 'band' => $file->band, 'code' => $entry['code']],
                [
                    'name' => $entry['name'], 'subject_group' => $entry['group'] ?? null, 'pathway' => $entry['pathway'] ?? null,
                    'version' => $file->version, 'source' => $file->source, 'is_stub' => $file->isStub, 'retired_at' => null,
                ],
            );
            $kept[] = $subject->id;

            foreach ($this->sync($subject->strands(), $entry['strands'] ?? [], 'name', 'name') as [$strand, $s]) {
                foreach ($this->sync($strand->subStrands(), $s['sub_strands'] ?? [], 'name', 'name') as [$subStrand, $t]) {
                    $this->sync($subStrand->outcomes(), $t['outcomes'] ?? [], 'statement', 'text');
                }
            }
        }

        CatalogueSubject::query()->where('curriculum', $file->curriculum)->where('band', $file->band)
            ->whereKeyNot($kept)->whereNull('retired_at')->update(['retired_at' => now()]);

        return count($kept);
    }

    /**
     * Makes one parent's children match the file, in the file's order.
     *
     * @template TChild of Model
     *
     * @param  HasMany<TChild, covariant Model>  $relation
     * @param  list<array<string, mixed>>  $entries
     * @return list<array{0: TChild, 1: array<string, mixed>}>
     */
    private function sync(HasMany $relation, array $entries, string $column, string $field): array
    {
        $foreignKey = $relation->getForeignKeyName();
        $related = $relation->getRelated();
        $pairs = [];

        foreach ($entries as $position => $entry) {
            $child = $related->newQuery()->updateOrCreate(
                [$foreignKey => $relation->getParentKey(), 'code' => $entry['code']],
                [$column => $entry[$field], 'position' => $position + 1, 'retired_at' => null],
            );
            $pairs[] = [$child, $entry];
        }

        $related->newQuery()->where($foreignKey, $relation->getParentKey())
            ->whereNotIn('code', array_column($entries, 'code'))->whereNull('retired_at')->update(['retired_at' => now()]);

        return $pairs;
    }
}
