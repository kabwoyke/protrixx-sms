<?php

declare(strict_types=1);

namespace App\Domain\Classes\Actions;

use App\Domain\Classes\Models\Level;
use App\Domain\School\Enums\SchoolLevel;

/**
 * Makes sure the school has a Level row for every grade in the bands it offers (and, on request,
 * the legacy 8-4-4 forms). Only ever adds: removing a level that classes use would orphan them.
 */
final class SyncLevels
{
    public const LEGACY = 'legacy';

    /**
     * @param  list<string>  $bands  band keys, SchoolLevel values or "legacy"
     * @return int how many levels were created
     */
    public function handle(array $bands): int
    {
        $catalogue = (array) config('kenya.levels');
        $valid = array_merge(array_map(fn (SchoolLevel $l): string => $l->value, SchoolLevel::cases()), [self::LEGACY]);
        $created = 0;
        $position = 0;

        foreach ($catalogue as $band => $grades) {
            foreach ($grades as $code => $name) {
                $position++;
                if (! in_array($band, $bands, true) || ! in_array($band, $valid, true)) {
                    continue;
                }

                $level = Level::query()->firstOrCreate(['code' => $code], ['name' => $name, 'band' => $band, 'position' => $position]);
                $created += $level->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $created;
    }
}
