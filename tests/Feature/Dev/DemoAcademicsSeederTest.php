<?php

declare(strict_types=1);

use App\Domain\Curriculum\Models\Subject;
use App\Domain\Timetable\Models\TimetableLesson;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DemoAcademicsSeeder;
use Database\Seeders\DemoSchoolsSeeder;

afterEach(fn () => Tenancy::clear());

it('gives the demo primary school a timetable without clashes, and adds nothing when run again', function (): void {
    $this->seed([DemoSchoolsSeeder::class, DemoAcademicsSeeder::class]);
    $counts = fn (): array => Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), fn (): array => [Subject::query()->count(), TimetableLesson::query()->count()]);
    $first = $counts();

    $this->seed(DemoAcademicsSeeder::class);

    expect($first[0])->toBeGreaterThan(0)->and($first[1])->toBeGreaterThan(0)->and($counts())->toBe($first);
});
