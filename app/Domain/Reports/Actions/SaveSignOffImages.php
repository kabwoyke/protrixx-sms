<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\SupportSession;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The head's signature and the school stamp. Raster only, on the private disk under the school's
 * folder. A replaced image is kept: reports already signed still print the one they were signed
 * with.
 */
final class SaveSignOffImages
{
    public const DISK = 'local';

    public function __construct(private readonly RecordAudit $audit) {}

    /** @throws ValidationException */
    public function handle(?UploadedFile $signature, ?UploadedFile $stamp): void
    {
        Gate::authorize(PermissionCatalogue::REPORTS_SIGN);
        SupportSession::forbid();

        $rules = ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:512', 'dimensions:max_width=1200,max_height=1200'];
        Validator::make(['signature' => $signature, 'stamp' => $stamp], ['signature' => $rules, 'stamp' => $rules])->validate();

        DB::transaction(function () use ($signature, $stamp): void {
            $school = Tenant::current();
            $changed = [];
            foreach (['signature' => $signature, 'stamp' => $stamp] as $name => $file) {
                if ($file === null) {
                    continue;
                }
                $path = $file->storeAs("tenants/{$school->id}/signoff", $name.'-'.bin2hex(random_bytes(6)).'.'.$file->extension(), self::DISK);
                if ($path === false) {
                    throw ValidationException::withMessages([$name => __('ui.reports.errors.upload')]);
                }
                $school->forceFill([$name.'_path' => $path]);
                $changed[] = $name;
            }

            if ($changed !== []) {
                $school->save();
                $this->audit->handle('reports.signoff_images_changed', $school, null, ['changed' => $changed]);
            }
        });
    }
}
