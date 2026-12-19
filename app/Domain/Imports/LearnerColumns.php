<?php

declare(strict_types=1);

namespace App\Domain\Imports;

/** The columns of the learner template. Import and export use the same ones. */
final class LearnerColumns
{
    public const ALL = [
        'admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'upi', 'knec_assessment_no',
        'birth_certificate_no', 'county', 'previous_school', 'class', 'guardian_name', 'guardian_phone', 'guardian_email', 'guardian_relationship',
    ];

    public const REQUIRED = ['first_name', 'last_name', 'gender', 'date_of_birth'];
}
