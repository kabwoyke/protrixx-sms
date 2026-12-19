<?php

declare(strict_types=1);

namespace App\Domain\School\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\Tenant;
use App\Support\Color\AccentColor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Saves the school's accent colour and logo. The accent is darkened until it passes WCAG AA with
 * white text, and the colour actually stored is returned so the screen can say what changed.
 * Logos are raster only (an SVG can carry script) and live on the private disk under the
 * school's own folder.
 */
final class SaveBranding
{
    public const LOGO_DISK = 'local';

    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(?string $accentColor, ?UploadedFile $logo, bool $removeLogo = false): Tenant
    {
        $data = Validator::make(
            ['accent_color' => $accentColor === '' ? null : $accentColor, 'logo' => $logo],
            [
                'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            ],
        )->validate();

        return DB::transaction(function () use ($data, $removeLogo): Tenant {
            $school = Tenant::current();
            $before = ['accent_color' => $school->accent_color, 'logo_path' => $school->logo_path];

            $school->accent_color = is_string($data['accent_color'] ?? null) ? AccentColor::accessible($data['accent_color']) : null;

            if ($data['logo'] instanceof UploadedFile) {
                $path = $data['logo']->storeAs("tenants/{$school->id}/branding", 'logo-'.bin2hex(random_bytes(6)).'.'.$data['logo']->extension(), self::LOGO_DISK);
                $this->discard($school->logo_path);
                $school->logo_path = $path === false ? null : $path;
            } elseif ($removeLogo) {
                $this->discard($school->logo_path);
                $school->logo_path = null;
            }

            $school->onboarding_step = max($school->onboarding_step, 3);
            $school->save();

            $this->audit->handle('school.branding_updated', $school, $before, ['accent_color' => $school->accent_color, 'logo_path' => $school->logo_path]);

            return $school;
        });
    }

    private function discard(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::LOGO_DISK)->delete($path);
        }
    }
}
