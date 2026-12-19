<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\Learner;
use Illuminate\Support\Facades\Storage;

/** Removes the photo file and forgets it. Allowed with or without consent. */
final class DeleteLearnerPhoto
{
    public function handle(Learner $learner): void
    {
        $path = $learner->photo_path;

        if ($path !== null) {
            $learner->forceFill(['photo_path' => null])->save();
            Storage::disk('local')->delete($path);
        }
    }
}
