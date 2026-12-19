<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Consent\Actions\HasConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Learners\Models\Learner;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores a learner's photo on the private disk. Nothing is stored without open photo consent. The
 * picture is redrawn as a small JPEG, which also drops camera metadata such as the GPS position.
 */
final class SaveLearnerPhoto
{
    public const MAX_KB = 5120;

    public const MAX_SIDE = 600;

    /** Bounds the memory GD needs to open the picture (about 16 megapixels). */
    private const MAX_PIXELS = 16_000_000;

    public function __construct(private readonly HasConsent $consent) {}

    /**
     * @throws ValidationException
     */
    public function handle(Learner $learner, UploadedFile $file): void
    {
        if (! $this->consent->handle($learner, ConsentPurpose::Photo)) {
            throw ValidationException::withMessages(['photo' => __('ui.consent.photo_needed')]);
        }

        Validator::make(['photo' => $file], ['photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_KB]])->validate();

        $jpeg = $this->redraw((string) $file->getRealPath());
        $path = "tenants/{$learner->tenant_id}/learners/{$learner->id}/photo/".Str::ulid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        $previous = $learner->photo_path;
        $learner->forceFill(['photo_path' => $path])->save();

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }
    }

    /**
     * @throws ValidationException
     */
    private function redraw(string $source): string
    {
        $size = @getimagesize($source);
        $image = $size === false || $size[0] * $size[1] > self::MAX_PIXELS ? false : @imagecreatefromstring((string) file_get_contents($source));

        if ($size === false || $image === false) {
            throw ValidationException::withMessages(['photo' => __('ui.consent.photo_unreadable')]);
        }

        $image = $this->upright($image, $source, $size[2]);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1.0, self::MAX_SIDE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 85);

        return (string) ob_get_clean();
    }

    /** Phones store the picture sideways and note the rotation in the metadata we are about to drop. */
    private function upright(GdImage $image, string $source, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($source);
        $angle = match (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        $rotated = $angle === 0 ? false : imagerotate($image, $angle, 0);

        return $rotated === false ? $image : $rotated;
    }
}
