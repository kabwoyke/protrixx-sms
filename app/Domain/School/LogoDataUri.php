<?php

declare(strict_types=1);

namespace App\Domain\School;

use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Actions\SaveBranding;
use Illuminate\Support\Facades\Storage;

/** The school logo inlined, so a generated document needs no network to draw it. */
final class LogoDataUri
{
    public function for(Tenant $school): ?string
    {
        $disk = Storage::disk(SaveBranding::LOGO_DISK);

        if ($school->logo_path === null || ! $disk->exists($school->logo_path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($school->logo_path).';base64,'.base64_encode((string) $disk->get($school->logo_path));
    }
}
