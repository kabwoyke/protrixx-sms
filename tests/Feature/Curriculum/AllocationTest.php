<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Curriculum\Actions\SaveClassAllocations;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Curriculum\Workload;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Curriculum\Allocations;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies', 'Subject Teacher', 'Parent / Guardian', 'Deputy Principal'] as $role) {
        $user = User::factory()->create(['name' => 'Test '.$role]);
        $this->members[$role] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
    }
    $this->actingAs($this->members['Director of Studies']->user);

    $level = Level::factory()->create(['band' => 'junior', 'code' => 'grade_7']);
    $this->class = ClassGroup::factory()->create(['level_id' => $level->id]);
    $this->maths = Subject::factory()->create(['name' => 'Alpha']);
    $this->art = Subject::factory()->create(['name' => 'Beta']);
    $this->teacher = $this->members['Subject Teacher']->id;
});

afterEach(fn () => Tenancy::clear());

it('allocates, changes and removes subjects of a class, and totals each teacher\'s lessons', function (): void {
    $screen = Livewire::test(Allocations::class)
        ->set('year', $this->class->academic_year_id)->set('class', $this->class->id)
        ->set("rows.{$this->maths->id}.teacher", $this->teacher)->set("rows.{$this->maths->id}.lessons", '5')
        ->set("rows.{$this->art->id}.lessons", '2')->set("rows.{$this->art->id}.block", 'Options')
        ->call('save')->assertHasNoErrors();

    $load = app(Workload::class)->for($this->class->academic_year_id)->firstWhere('name', 'Test Subject Teacher');
    expect(SubjectAllocation::query()->count())->toBe(2)->and($load['lessons'])->toBe(5);

    $screen->set('view', 'workload')->assertSee('5 lessons a week')->set('view', 'class')
        ->set("rows.{$this->art->id}.lessons", '0')->call('save');
    expect(SubjectAllocation::query()->sole()->subject_id)->toBe($this->maths->id);
});

it('offers only active members who teach', function (): void {
    $save = fn (string $teacher) => app(SaveClassAllocations::class)->handle($this->class, [$this->maths->id => ['teacher' => $teacher, 'lessons' => 3]]);

    expect(fn () => $save($this->members['Parent / Guardian']->id))->toThrow(ValidationException::class);

    $save($this->teacher);
    $this->members['Subject Teacher']->forceFill(['status' => 'suspended'])->save();
    $load = app(Workload::class)->for($this->class->academic_year_id)->firstWhere('name', 'Test Subject Teacher');
    expect($load['available'])->toBeFalse()->and(fn () => $save($this->teacher))->toThrow(ValidationException::class);
});

it('refuses a subject of another level group, another school, or without the ability', function (): void {
    $senior = Subject::factory()->create(['band' => 'senior']);
    $foreign = Tenancy::run(Tenant::factory()->create()->id, fn () => Subject::factory()->create());

    foreach ([$senior->id, $foreign->id] as $id) {
        expect(fn () => app(SaveClassAllocations::class)->handle($this->class, [$id => ['lessons' => 3]]))->toThrow(NotFoundHttpException::class);
    }

    $this->actingAs($this->members['Deputy Principal']->user);
    Livewire::test(Allocations::class)->assertOk()->assertDontSee('type="submit"', false);
    expect(fn () => app(SaveClassAllocations::class)->handle($this->class, []))->toThrow(AuthorizationException::class);

    $this->actingAs($this->members['Subject Teacher']->user);
    Livewire::test(Allocations::class)->assertForbidden();
});
