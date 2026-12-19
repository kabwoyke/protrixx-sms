<?php

declare(strict_types=1);

namespace App\Domain\Admissions;

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Actions\SaveBranding;
use App\Domain\School\Models\Term;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;

/** The data an admission letter is made from, in the guardian's preferred language. */
final class AdmissionLetter
{
    /**
     * @return array{school: Tenant, application: AdmissionApplication, logo: string|null, termStartsOn: CarbonInterface|null, locale: string}
     */
    public function data(AdmissionApplication $application): array
    {
        $school = Tenant::current();
        $application->loadMissing(['learner', 'level', 'academicYear']);
        $disk = Storage::disk(SaveBranding::LOGO_DISK);
        $logo = $school->logo_path !== null && $disk->exists($school->logo_path)
            ? 'data:'.$disk->mimeType($school->logo_path).';base64,'.base64_encode((string) $disk->get($school->logo_path))
            : null;

        return [
            'school' => $school,
            'application' => $application,
            'logo' => $logo,
            'termStartsOn' => Term::query()->where('academic_year_id', $application->academic_year_id)->orderBy('number')->first()?->starts_on,
            'locale' => $application->preferred_language,
        ];
    }
}
