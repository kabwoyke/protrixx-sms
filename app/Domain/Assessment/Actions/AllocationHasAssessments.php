<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Assessment\Models\Assessment;

/** Other modules ask this before removing a subject from a class. */
final class AllocationHasAssessments
{
    public function handle(string $allocationId): bool
    {
        return Assessment::query()->where('allocation_id', $allocationId)->exists();
    }
}
