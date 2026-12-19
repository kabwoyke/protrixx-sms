<?php

declare(strict_types=1);

namespace App\Domain\Learners;

use App\Domain\Consent\Actions\HasConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Learners\Models\Learner;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * The only way to a learner's photo. Screens, ID cards and exports ask here, never the disk or the
 * photo_path column: without open photo consent there is no photo, whatever is on file.
 */
final class LearnerPhoto
{
    public const URL_MINUTES = 5;

    public function __construct(private readonly HasConsent $consent) {}

    /** The stored file's path on the private disk, only if it may be used. */
    public function path(Learner $learner): ?string
    {
        $path = $learner->photo_path;

        if ($path === null || ! $this->consent->handle($learner, ConsentPurpose::Photo) || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return $path;
    }

    /** A short-lived signed link for the current school, or null. Consent is checked again when it is opened. */
    public function url(Learner $learner): ?string
    {
        if ($this->path($learner) === null) {
            return null;
        }

        return URL::temporarySignedRoute('learners.photo', now()->addMinutes(self::URL_MINUTES), ['learner' => $learner->id]);
    }
}
