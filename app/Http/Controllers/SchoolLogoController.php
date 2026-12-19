<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Actions\SaveBranding;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Serves the current school's own logo (and no other) to its signed-in members. */
final class SchoolLogoController
{
    public function __invoke(): StreamedResponse
    {
        $path = Tenant::current()->logo_path;
        $disk = Storage::disk(SaveBranding::LOGO_DISK);

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
