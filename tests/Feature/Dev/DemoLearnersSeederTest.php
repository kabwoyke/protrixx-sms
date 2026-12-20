<?php

declare(strict_types=1);

use App\Domain\BulkOperations\Actions\StartBulkOperation;
use App\Domain\BulkOperations\BulkOperationType;
use App\Domain\Classes\Actions\CreateRolloverClasses;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Models\Learner;
use App\Domain\School\Models\AcademicYear;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DemoLearnersSeeder;
use Database\Seeders\DemoSchoolsSeeder;

afterEach(fn () => Tenancy::clear());

it('fills the demo secondary school, once, and rolls the whole of it into the next year', function (): void {
    $this->seed(DemoSchoolsSeeder::class);
    $this->seed(DemoLearnersSeeder::class);
    $this->seed(DemoLearnersSeeder::class);

    Tenancy::set(DemoSchoolsSeeder::tenantId('demo-secondary'));
    $this->actingAs(User::query()->where('email', DemoSchoolsSeeder::email('demo-secondary', 'principal'))->firstOrFail());

    $old = AcademicYear::query()->where('year', now()->year)->sole();
    $new = AcademicYear::query()->where('year', now()->year + 1)->sole();
    expect(Learner::query()->count())->toBe(DemoLearnersSeeder::COUNT);

    app(CreateRolloverClasses::class)->handle($old->id, $new->id);
    $start = microtime(true);
    // Through the background job (run at once by the test queue), as the screen starts it.
    $operation = app(StartBulkOperation::class)->handle(BulkOperationType::Rollover, [
        'from' => $old->id, 'to' => $new->id, 'effective_on' => $old->ends_on->toDateString(), 'exceptions' => [],
    ]);
    $done = $operation->fresh()->result;
    fwrite(STDERR, sprintf("\nRollover of %d learners: %.1f s\n", DemoLearnersSeeder::COUNT, microtime(true) - $start));

    expect($done['promoted'] + $done['graduated'])->toBe(DemoLearnersSeeder::COUNT)
        ->and($done['skipped'])->toBe(0)
        ->and($done['graduated'])->toBeGreaterThan(0)
        ->and(Enrolment::query()->where('academic_year_id', $new->id)->where('status', 'active')->count())->toBe($done['promoted'])
        ->and(Enrolment::query()->where('academic_year_id', $old->id)->where('status', 'active')->count())->toBe(0)
        ->and(Learner::query()->where('status', 'graduated')->count())->toBe($done['graduated']);
});
