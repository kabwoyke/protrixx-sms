<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Streams a learner's document through the app: tenant-scoped binding, permission middleware, no public URL. */
final class LearnerDocumentController extends Controller
{
    public function __invoke(Learner $learner, LearnerDocument $document): StreamedResponse
    {
        abort_unless($document->learner_id === $learner->id, 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
