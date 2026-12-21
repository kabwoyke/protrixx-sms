<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Navigation\StaffNavigation;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;

/** @return array<string, User> */
function staffOf(Tenant $school, array $roles): array
{
    $people = [];
    Tenancy::run($school->id, function () use ($roles, &$people): void {
        foreach ($roles as $role) {
            $user = User::factory()->create(['name' => "{$role} Person"]);
            SchoolMembership::factory()->create(['user_id' => $user->id]);
            $user->assignRole($role);
            $people[$role] = $user;
        }
    });

    return $people;
}

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'shell-a']);
    $this->other = Tenant::factory()->create(['slug' => 'shell-b']);
    (new ProvisionSchoolRoles)->handle($this->school);
    (new ProvisionSchoolRoles)->handle($this->other);
    $this->staff = staffOf($this->school, ['Principal', 'Class Teacher', 'Bursar', 'Registrar', 'Librarian', 'Proprietor', 'Parent / Guardian']);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => 'shell-a']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

/** @return list<string> */
function menuKeys(User $user, Tenant $school): array
{
    return array_column(StaffNavigation::for($user, $school), 'key');
}

describe('navigation follows the role', function (): void {
    it('gives the principal everything, including set-up until it is finished', function (): void {
        expect(menuKeys($this->staff['Principal'], $this->school))->toBe(['home', 'onboarding', 'learners', 'admissions', 'classes', 'subjects', 'allocations', 'timetable', 'calendar', 'assessments', 'reports', 'analytics', 'grading', 'imports', 'privacy', 'members', 'staff', 'roles', 'settings', 'audit']);

        $this->school->forceFill(['onboarding_completed_at' => now()])->save();
        expect(menuKeys($this->staff['Principal'], $this->school->fresh()))->toBe(['home', 'learners', 'admissions', 'classes', 'subjects', 'allocations', 'timetable', 'calendar', 'assessments', 'reports', 'analytics', 'grading', 'imports', 'privacy', 'members', 'staff', 'roles', 'settings', 'audit']);
    });

    it('shows each other role only what it may open', function (string $role, array $expected): void {
        expect(menuKeys($this->staff[$role], $this->school))->toBe($expected);
    })->with([
        'class teacher' => ['Class Teacher', ['home', 'learners', 'classes', 'timetable', 'calendar', 'assessments', 'reports', 'analytics']],
        'bursar' => ['Bursar', ['home', 'calendar']],
        'registrar' => ['Registrar', ['home', 'learners', 'admissions', 'classes', 'calendar', 'imports', 'members']],
        'proprietor' => ['Proprietor', ['home', 'learners', 'classes', 'calendar', 'analytics', 'members', 'staff', 'roles', 'audit']],
        'parent' => ['Parent / Guardian', ['home']],
    ]);

    it('never lists a link the person would be refused', function (string $role): void {
        $user = $this->staff[$role];

        foreach (StaffNavigation::for($user, $this->school) as $item) {
            $this->actingAs($user)->get(route($item['route']))->assertOk();
        }
    })->with(['Principal', 'Class Teacher', 'Bursar', 'Registrar', 'Proprietor', 'Parent / Guardian']);
});

describe('home panels follow the role', function (): void {
    it('chooses panels from dashboard abilities, in a fixed order', function (string $role, array $expected): void {
        expect(StaffNavigation::dashboards($this->staff[$role]))->toBe($expected);
    })->with([
        'principal' => ['Principal', ['leadership', 'teaching', 'finance', 'administration']],
        'class teacher' => ['Class Teacher', ['teaching']],
        'bursar' => ['Bursar', ['finance']],
        'librarian' => ['Librarian', ['administration']],
        'proprietor' => ['Proprietor', ['leadership']],
        'parent' => ['Parent / Guardian', []],
    ]);

    it('shows a bursar a finance first screen and nothing meant for others', function (): void {
        $this->actingAs($this->staff['Bursar'])->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.panels.finance.title'))
            ->assertDontSee(__('ui.dashboard.panels.teaching.title'))
            ->assertDontSee(__('ui.dashboard.panels.leadership.title'))
            ->assertDontSee(__('ui.dashboard.setup_title'))
            ->assertDontSee(__('ui.nav.roles'));
    });

    it('shows a class teacher teaching only', function (): void {
        $this->actingAs($this->staff['Class Teacher'])->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.panels.teaching.title'))
            ->assertDontSee(__('ui.dashboard.panels.finance.title'));
    });

    it('greets by first name and says the panels are not live yet, with no invented figures', function (): void {
        $this->actingAs($this->staff['Principal'])->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.greeting', ['name' => 'Principal']))
            ->assertSee(__('ui.dashboard.coming_soon'))
            ->assertSee($this->school->name);
    });

    it('gives someone with no home screen a clear, kind explanation', function (): void {
        $this->actingAs($this->staff['Parent / Guardian'])->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.empty_title'));
    });

    it('nudges only people who can finish set-up, and only until it is done', function (): void {
        $this->actingAs($this->staff['Principal'])->get('http://shell-a.localhost/')->assertSee(__('ui.dashboard.setup_title'))->assertSee('/onboarding', false);
        $this->actingAs($this->staff['Registrar'])->get('http://shell-a.localhost/')->assertDontSee(__('ui.dashboard.setup_title'));

        $this->school->forceFill(['onboarding_completed_at' => now()])->save();
        $this->actingAs($this->staff['Principal'])->get('http://shell-a.localhost/')->assertDontSee(__('ui.dashboard.setup_title'));
    });

    it('offers shortcuts to the same places as the menu, minus home and set-up', function (): void {
        $this->actingAs($this->staff['Proprietor'])->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.shortcuts'))
            ->assertSee('/members', false)->assertSee('/roles', false)->assertSee('/audit', false)->assertDontSee('/settings', false);
    });
});

describe('the shell itself', function (): void {
    it('renders the menu in the header on every school page, for desktop and mobile', function (): void {
        $html = $this->actingAs($this->staff['Principal'])->get('http://shell-a.localhost/')->getContent();

        expect(substr_count((string) $html, '/audit"'))->toBeGreaterThanOrEqual(2);
    });

    it('speaks Kiswahili when asked', function (): void {
        $this->actingAs($this->staff['Bursar'])->withCookie('locale', 'sw')->get('http://shell-a.localhost/')->assertOk()
            ->assertSee(__('ui.dashboard.panels.finance.title', [], 'sw'));
    });

    it('keeps the plain public menu on the central page', function (): void {
        $this->get('http://localhost/')->assertOk()->assertSee(__('ui.nav.home'))->assertDontSee(__('ui.nav.audit'));
    });

    it('does not show a person another school\'s name or menu', function (): void {
        $this->actingAs($this->staff['Principal'])->get('http://shell-a.localhost/')->assertDontSee($this->other->name);
    });
});
