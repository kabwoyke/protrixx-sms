<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\LearnerDocument;
use Illuminate\Support\Facades\Storage;

final class DeleteLearnerDocument
{
    public function handle(LearnerDocument $document): void
    {
        Storage::disk('local')->delete($document->path);
        $document->delete();
    }
}
