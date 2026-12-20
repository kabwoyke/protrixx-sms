<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Curriculum\Actions\AdoptCatalogueSubjects;
use App\Domain\Curriculum\Actions\LoadCatalogue;
use App\Domain\Curriculum\Models\Subject;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Curriculum\Subjects;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    app(LoadCatalogue::class)->handle(storage_path('framework/testing/no-references'));
    $this->a = Tenant::factory()->create(['levels' => ['junior', 'senior']]);
    $this->b = Tenant::factory()->create(['levels' => ['junior']]);
    (new ProvisionSchoolRoles)->handle($this->a);
    Tenancy::set($this->a->id);
    URL::defaults(['school' => $this->a->slug]);

    $this->users = [];
    foreach (['Director of Studies', 'Deputy Principal', 'Bursar'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
    $this->actingAs($this->users['Director of Studies']);
});

afterEach(fn () => Tenancy::clear());

it('adds the catalogue subjects of a band once, marked as stubs, with their strands', function (): void {
    Livewire::test(Subjects::class)
        ->assertSet('band', 'junior')
        ->call('adopt')->assertSee('STUB Subject A')->assertSee('Placeholder')
        ->call('adopt')
        ->call('toggle', Subject::query()->where('name', 'STUB Subject A')->sole()->id)->assertSee('STUB Strand 1');

    expect(Subject::query()->count())->toBe(4)
        ->and(Tenancy::run($this->b->id, fn () => Subject::query()->count()))->toBe(0);
});

it('adds, renames and switches off the school\'s own subjects, without duplicates in a band', function (): void {
    $screen = Livewire::test(Subjects::class)->set('name', 'Chess')->call('save')->assertHasNoErrors()
        ->set('name', 'Chess')->call('save')->assertHasErrors('name');

    $chess = Subject::query()->sole();
    expect([$chess->curriculum, $chess->catalogue_subject_id])->toBe(['cbc', null]);

    $screen->call('edit', $chess->id)->set('name', 'Chess club')->call('save')->assertHasNoErrors()
        ->call('setActive', $chess->id, false)->assertSee('Switched off');
    expect([$chess->fresh()->name, $chess->fresh()->is_active])->toBe(['Chess club', false]);

    $screen->set('band', 'senior')->set('name', 'Chess club')->set('pathway', 'stem')->call('save')->assertHasNoErrors();
    expect(Subject::query()->where('band', 'senior')->sole()->pathway)->toBe('stem');
});

it('refuses a band the school does not offer', function (): void {
    Livewire::test(Subjects::class)->set('band', 'pre_primary')->set('name', 'Chess')->call('save')->assertHasErrors('band');
    Livewire::test(Subjects::class)->set('band', 'pre_primary')->call('adopt')->assertStatus(404);
});

it('lets a viewer look but not change, and keeps others out', function (): void {
    $this->actingAs($this->users['Deputy Principal']);
    Livewire::test(Subjects::class)->assertDontSee('Add your own subject')->call('adopt')->assertForbidden();
    expect(fn () => app(AdoptCatalogueSubjects::class)->handle('junior'))->toThrow(AuthorizationException::class);

    $this->actingAs($this->users['Bursar']);
    Livewire::test(Subjects::class)->assertForbidden();
});

it('cannot reach another school\'s subject', function (): void {
    $foreign = Tenancy::run($this->b->id, fn () => Subject::factory()->create());

    Livewire::test(Subjects::class)->call('edit', $foreign->id)->assertStatus(404);
    Livewire::test(Subjects::class)->call('setActive', $foreign->id, false)->assertStatus(404);
});
