<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\LearnerGuardian;
use Illuminate\Support\Facades\DB;

/** Removes one learner-guardian link; a guardian left with no learners is soft-deleted. */
final class UnlinkGuardian
{
    public function handle(LearnerGuardian $link): void
    {
        DB::transaction(function () use ($link): void {
            $guardian = $link->guardian;
            $link->delete();

            if (! $guardian->learnerLinks()->exists()) {
                $guardian->delete();
            }
        });
    }
}
