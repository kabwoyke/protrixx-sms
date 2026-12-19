<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Actions\SaveClassGroup;
use App\Domain\Classes\Actions\SaveStream;
use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Livewire\Tenant\Classes\Index as ClassesIndex;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'classes-a']);
    $this->b = Tenant::factory()->create(['slug' => 'classes-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'classes-a']);
    $this->registrar = User::factory()->create();
    $this->teacher = User::factory()->create();
    $this->nurse = User::factory()->create();
    SchoolMembership::factory()->create(['user_id' => $this->registrar->id]);
    $this->teacherM = SchoolMembership::factory()->create(['user_id' => $this->teacher->id]);
    SchoolMembership::factory()->create(['user_id' => $this->nurse->id]);
    $this->registrar->assignRole('Registrar');
    $this->teacher->assignRole('Class Teacher');
    $this->nurse->assignRole('Librarian');
    $this->year = AcademicYear::factory()->create();
    (new SyncLevels)->handle(['upper_primary']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

it('creates levels only for the bands a school offers, and never twice', function (): void {
    expect(Level::query()->pluck('code')->all())->toBe(['grade_4', 'grade_5', 'grade_6'])
        ->and((new SyncLevels)->handle(['upper_primary']))->toBe(0)
        ->and((new SyncLevels)->handle(['legacy']))->toBe(4)
        ->and(Level::query()->count())->toBe(7);
});

it('refuses a duplicate class and keeps one per level and stream', function (): void {
    $level = Level::query()->where('code', 'grade_4')->firstOrFail();
    $east = (new SaveStream(app(RecordAudit::class)))->handle('East');
    $save = app(SaveClassGroup::class);

    $save->handle($this->year->id, $level->id, null, null);
    $save->handle($this->year->id, $level->id, $east->id, $this->teacherM->id);

    expect(fn () => $save->handle($this->year->id, $level->id, null, null))->toThrow(ValidationException::class)
        ->and(fn () => $save->handle($this->year->id, $level->id, $east->id, null))->toThrow(ValidationException::class)
        ->and(ClassGroup::query()->count())->toBe(2);
});

it('refuses a stream name used twice in one school but allows it in another', function (): void {
    $save = app(SaveStream::class);
    $save->handle('East');

    expect(fn () => $save->handle('East'))->toThrow(ValidationException::class);

    Tenancy::run($this->b->id, fn () => $save->handle('East'));
    expect(Stream::query()->count())->toBe(1);
});

it('cannot attach another school\'s level, stream or teacher', function (): void {
    $foreignLevel = Tenancy::run($this->b->id, fn () => Level::factory()->create());
    $foreignTeacher = Tenancy::run($this->b->id, fn () => SchoolMembership::factory()->create());
    $own = Level::query()->firstOrFail();
    $save = app(SaveClassGroup::class);

    expect(fn () => $save->handle($this->year->id, $foreignLevel->id, null, null))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $save->handle($this->year->id, $own->id, null, $foreignTeacher->id))->toThrow(ModelNotFoundException::class);
});

describe('the classes screen', function (): void {
    it('lets a registrar create a class and a class teacher read it', function (): void {
        $level = Level::query()->where('code', 'grade_5')->firstOrFail();

        Livewire::actingAs($this->registrar)->test(ClassesIndex::class)
            ->set('levelId', $level->id)->call('addClass')->assertHasNoErrors();

        expect(ClassGroup::query()->count())->toBe(1);

        $this->actingAs($this->teacher)->get('http://classes-a.localhost/classes')->assertOk()->assertSee('Grade 5');
    });

    it('turns a class teacher away from changes and a librarian from the page', function (): void {
        Livewire::actingAs($this->teacher)->test(ClassesIndex::class)->call('addLegacyForms')->assertForbidden();
        $this->actingAs($this->nurse)->get('http://classes-a.localhost/classes')->assertForbidden();
    });

    it('shows nothing from another school and rejects its ids', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => Level::factory()->create(['name' => 'Foreign Grade']));

        Livewire::actingAs($this->registrar)->test(ClassesIndex::class)
            ->assertDontSee('Foreign Grade')
            ->set('levelId', $foreign->id)->call('addClass')->assertNotFound();
    });

    it('adds the legacy forms on request', function (): void {
        Livewire::actingAs($this->registrar)->test(ClassesIndex::class)->call('addLegacyForms');

        expect(Level::query()->where('band', 'legacy')->count())->toBe(4);
    });
});
