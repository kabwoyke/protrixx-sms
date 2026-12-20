<?php

declare(strict_types=1);

use App\Domain\Access\Models\Role;
use App\Domain\Access\RoleTemplates;
use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSchoolsSeeder;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(DemoSchoolsSeeder::class);
});

afterEach(function (): void {
    Tenancy::clear();
});

it('creates the two demo schools with fixed ids', function (): void {
    expect(Tenant::query()->orderBy('slug')->pluck('id', 'slug')->all())->toBe([
        'demo-primary' => '01JDEMT0000000000000000001',
        'demo-secondary' => '01JDEMT0000000000000000002',
    ]);
    expect(Str::isUlid('01JDEMT0000000000000000001'))->toBeTrue();
});

it('gives each school one member per role template, with the right role', function (string $slug): void {
    Tenancy::run(Tenant::query()->where('slug', $slug)->value('id'), function (): void {
        expect(SchoolMembership::query()->count())->toBe(count(RoleTemplates::all()));

        foreach (RoleTemplates::all() as $key => $template) {
            $role = Role::query()->where('template_key', $key)->firstOrFail();
            expect(User::query()->role($role)->count())->toBe(1, "{$template['name']} should have exactly one person");
        }
    });
})->with(['demo-primary', 'demo-secondary']);

it('uses only invented contact details', function (): void {
    foreach (User::query()->get() as $user) {
        expect($user->phone)->toMatch('/^\+2547000000\d\d$/')->and($user->email)->toEndWith('@gmail.com');
    }

    expect(User::query()->pluck('phone')->unique()->count())->toBe(User::query()->count())->and(User::query()->count())->toBe(36);
});

it('keeps people of one school out of the other', function (): void {
    $primaryPrincipal = User::query()->where('email', DemoSchoolsSeeder::email('demo-primary', 'principal'))->firstOrFail();

    expect(Tenancy::run(DemoSchoolsSeeder::tenantId('demo-secondary'), fn () => SchoolMembership::query()->where('user_id', $primaryPrincipal->id)->exists()))->toBeFalse();
});

it('lets every demo account sign in with the documented password', function (): void {
    foreach (['principal', 'bursar', 'class-teacher'] as $role) {
        Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), function () use ($role): void {
            expect(app(AuthenticateUser::class)->handle(DemoSchoolsSeeder::email('demo-primary', $role), DemoSchoolsSeeder::PASSWORD, '127.0.0.1'))->not->toBeNull();
        });
    }
});

it('also lets people sign in by phone number', function (): void {
    Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), function (): void {
        expect(app(AuthenticateUser::class)->handle(DemoSchoolsSeeder::phone('demo-primary', 1), DemoSchoolsSeeder::PASSWORD, '127.0.0.1'))->not->toBeNull();
    });
});

it('leaves one school fully set up and the other waiting, so both states can be seen', function (): void {
    expect(Tenant::query()->where('slug', 'demo-primary')->firstOrFail()->isOnboarded())->toBeTrue()
        ->and(Tenant::query()->where('slug', 'demo-secondary')->firstOrFail()->isOnboarded())->toBeFalse();

    Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), function (): void {
        expect(AcademicYear::query()->where('year', now()->year)->firstOrFail()->terms)->toHaveCount(3);
    });
    Tenancy::run(DemoSchoolsSeeder::tenantId('demo-secondary'), fn () => expect(AcademicYear::query()->count())->toBe(0));
});

it('adds a console admin who still has to set up two-step verification', function (): void {
    $admin = PlatformAdmin::query()->where('email', DemoSchoolsSeeder::PLATFORM_ADMIN_EMAIL)->firstOrFail();

    expect($admin->hasTwoFactor())->toBeFalse();
});

it('can be run again without changing or duplicating anything', function (): void {
    $before = [Tenant::query()->count(), User::query()->count(), PlatformAdmin::query()->count(), Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), fn () => [SchoolMembership::query()->count(), Role::query()->count(), AcademicYear::query()->count()])];
    $hash = User::query()->where('email', DemoSchoolsSeeder::email('demo-primary', 'principal'))->value('password');

    $this->seed(DemoSchoolsSeeder::class);

    expect([Tenant::query()->count(), User::query()->count(), PlatformAdmin::query()->count(), Tenancy::run(DemoSchoolsSeeder::tenantId('demo-primary'), fn () => [SchoolMembership::query()->count(), Role::query()->count(), AcademicYear::query()->count()])])->toBe($before)
        ->and(User::query()->where('email', DemoSchoolsSeeder::email('demo-primary', 'principal'))->value('password'))->toBe($hash);
});

it('refuses to run outside local development and tests', function (string $environment): void {
    app()->detectEnvironment(fn () => $environment);

    expect(fn () => (new DemoSchoolsSeeder)->run())->toThrow(RuntimeException::class, 'refusing to run');
})->with(['production', 'staging']);

it('is wired into db:seed', function (): void {
    expect((new ReflectionClass(DatabaseSeeder::class))->getMethod('run')->getFileName())->toContain('DatabaseSeeder.php');
    $this->artisan('db:seed')->assertSuccessful();
    expect(Tenant::query()->count())->toBe(2);
});
