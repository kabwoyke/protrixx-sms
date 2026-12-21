<?php

declare(strict_types=1);

use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DemoAcademicsSeeder;
use Database\Seeders\DemoAssessmentsSeeder;
use Database\Seeders\DemoSchoolsSeeder;

it('adds demo assessments once', function (): void {
    $this->seed([DemoSchoolsSeeder::class, DemoAcademicsSeeder::class, DemoAssessmentsSeeder::class]);
    $this->seed(DemoAssessmentsSeeder::class);

    Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), function (): void {
        expect(GradingScheme::query()->count())->toBe(1)
            ->and(Assessment::query()->count())->toBe(2)
            ->and(AssessmentResult::query()->count())->toBe(24);
    });
});
