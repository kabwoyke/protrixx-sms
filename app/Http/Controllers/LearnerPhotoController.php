<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Learners\LearnerPhoto;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\VisibleLearners;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a learner's photo. Needs sign-in, the learners:view ability, a live signature and, at
 * this moment, open photo consent; anything missing looks like "no photo".
 */
final class LearnerPhotoController extends Controller
{
    public function __invoke(Request $request, Learner $learner, LearnerPhoto $photos, VisibleLearners $visible): StreamedResponse
    {
        $path = $request->hasValidSignature() && $visible->query()->whereKey($learner->id)->exists() ? $photos->path($learner) : null;
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, 'photo.jpg', ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
