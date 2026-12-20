<?php

declare(strict_types=1);

namespace App\Domain\Admissions;

use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\LogoDataUri;
use App\Domain\School\Models\Term;
use Carbon\CarbonInterface;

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

        return [
            'school' => $school,
            'application' => $application,
            'logo' => app(LogoDataUri::class)->for($school),
            'termStartsOn' => Term::query()->where('academic_year_id', $application->academic_year_id)->orderBy('number')->first()?->starts_on,
            'locale' => $application->preferred_language,
        ];
    }
}
