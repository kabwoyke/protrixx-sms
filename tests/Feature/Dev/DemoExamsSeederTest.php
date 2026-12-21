<?php

declare(strict_types=1);

use App\Domain\Assessment\ExamResults;
use App\Domain\Assessment\Models\Exam;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DemoExamsSeeder;
use Database\Seeders\DemoSchoolsSeeder;

it('adds demo exams once, with a mean grade for every learner', function (): void {
    $this->seed([DemoSchoolsSeeder::class, DemoExamsSeeder::class]);
    $this->seed(DemoExamsSeeder::class);

    Tenancy::run(DemoSchoolsSeeder::tenantId('demo-secondary'), function (): void {
        expect(Exam::query()->count())->toBe(2);

        $results = app(ExamResults::class)->for(Exam::query()->firstOrFail());

        expect($results['rows'])->toHaveCount(16)
            ->and(collect($results['rows'])->pluck('overall.status')->unique()->all())->toBe(['graded']);
    });
});
