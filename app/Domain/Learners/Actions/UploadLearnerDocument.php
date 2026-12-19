<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Stores a learner's document (birth certificate, transfer letter, ...) on the private disk under
 * a tenant-prefixed path with a random file name. Documents are served only through an
 * authorised download, never by a public URL.
 */
final class UploadLearnerDocument
{
    public const TYPES = ['birth_certificate', 'transfer_letter', 'previous_report', 'medical', 'other'];

    public const MAX_KB = 5120;

    /**
     * @throws ValidationException
     */
    public function handle(Learner $learner, UploadedFile $file, string $type): LearnerDocument
    {
        Validator::make(['file' => $file, 'type' => $type], [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
            'type' => ['required', Rule::in(self::TYPES)],
        ])->validate();

        $path = Storage::disk('local')->putFile("tenants/{$learner->tenant_id}/learners/{$learner->id}/documents", $file);
        $name = (string) preg_replace('/[^\p{L}\p{N}\.\-_ ]/u', '', basename($file->getClientOriginalName()));

        return LearnerDocument::query()->create([
            'learner_id' => $learner->id,
            'type' => $type,
            'original_name' => mb_substr($name === '' ? 'document' : $name, 0, 150),
            'path' => (string) $path,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ]);
    }
}
