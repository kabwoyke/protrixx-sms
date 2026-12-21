<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\CloneSchemeTemplate;
use App\Domain\Assessment\Actions\DeleteSchemeDraft;
use App\Domain\Assessment\Actions\PublishScheme;
use App\Domain\Assessment\Actions\SaveSchemeDraft;
use App\Domain\Assessment\Actions\StartSchemeVersion;
use App\Domain\Assessment\Grading\GradingEvaluator;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Assessment\Schemes;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies', 'Head of Department', 'Subject Teacher'] as $role) {
        $user = User::factory()->create(['name' => 'Test '.$role]);
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->members[$role] = $user;
    }
    $this->actingAs($this->members['Director of Studies']);
});

/** @return array<string, mixed> what the editor would send for a draft, unchanged */
function schemeForm(GradingScheme $scheme): array
{
    $definition = $scheme->definition;

    return [
        'name' => $scheme->name,
        'mode' => $definition['rounding']['mode'],
        'decimals' => $definition['rounding']['decimals'],
        'aggregation' => $definition['aggregation']['type'] ?? 'none',
        'best_n' => 1,
        'bands' => array_map(fn (array $band): array => array_diff_key($band, ['code' => true]), $definition['bands']),
        'weighting' => array_column($definition['weighting'] ?? [], 'percent'),
    ];
}

function publishedKjsea(): GradingScheme
{
    return app(PublishScheme::class)->handle(app(CloneSchemeTemplate::class)->handle('cbc-8-level-kjsea', 'Junior school'), true);
}

it('copies a template into the school\'s own draft', function (): void {
    $scheme = app(CloneSchemeTemplate::class)->handle('cbc-8-level-kjsea', 'Junior school');

    expect($scheme->version)->toBe(1)
        ->and($scheme->isPublished())->toBeFalse()
        ->and($scheme->definition['bands'])->toHaveCount(8)
        ->and($scheme->definition['status'])->toBe('draft');
});

it('refuses a draft whose levels leave marks out, and keeps the old values', function (): void {
    $scheme = app(CloneSchemeTemplate::class)->handle('cbc-4-level', 'Primary');
    $form = schemeForm($scheme);
    $form['bands'][0]['min'] = '80';

    expect(fn () => app(SaveSchemeDraft::class)->handle($scheme, $form))->toThrow(ValidationException::class)
        ->and($scheme->refresh()->definition['bands'][0]['min'])->toBe('75');
});

it('will not publish placeholder boundaries until the school replaces them', function (): void {
    $scheme = app(CloneSchemeTemplate::class)->handle('cbc-4-level', 'Primary');
    expect(fn () => app(PublishScheme::class)->handle($scheme, true))->toThrow(ValidationException::class);

    $form = schemeForm($scheme);
    $form['bands'][0]['min'] = '80';
    $form['bands'][1]['max'] = '79';
    app(SaveSchemeDraft::class)->handle($scheme, $form);

    expect(app(PublishScheme::class)->handle($scheme, true)->isPublished())->toBeTrue();
});

it('needs the unverified values to be confirmed', function (): void {
    $scheme = app(CloneSchemeTemplate::class)->handle('cbc-8-level-kjsea', 'Junior school');

    expect(fn () => app(PublishScheme::class)->handle($scheme, false))->toThrow(ValidationException::class);
});

it('freezes a published version in the actions, the model and the database', function (): void {
    $scheme = publishedKjsea();

    expect(fn () => app(SaveSchemeDraft::class)->handle($scheme, schemeForm($scheme)))->toThrow(ValidationException::class)
        ->and(fn () => app(DeleteSchemeDraft::class)->handle($scheme))->toThrow(ValidationException::class)
        ->and(fn () => $scheme->update(['name' => 'Other']))->toThrow(LogicException::class)
        ->and(fn () => $scheme->fresh()->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::table('grading_schemes')->where('id', $scheme->id)->update(['name' => 'Other']))->toThrow(QueryException::class)
        ->and(fn () => DB::table('grading_schemes')->where('id', $scheme->id)->delete())->toThrow(QueryException::class);
});

it('leaves the old version grading as before when a new one is published', function (): void {
    $first = publishedKjsea();
    $before = (new GradingEvaluator)->evaluate($first->definition, '90');

    $draft = app(StartSchemeVersion::class)->handle($first);
    expect(app(StartSchemeVersion::class)->handle($first)->id)->toBe($draft->id);

    $form = schemeForm($draft);
    $form['bands'][0]['min'] = '95';
    $form['bands'][1]['max'] = '94';
    app(PublishScheme::class)->handle(app(SaveSchemeDraft::class)->handle($draft, $form), true);

    expect($draft->version)->toBe(2)
        ->and((new GradingEvaluator)->evaluate($draft->definition, '90')['band'])->toBe('EE2')
        ->and((new GradingEvaluator)->evaluate($first->fresh()->definition, '90'))->toBe($before);
});

it('lets a head of department look but not change', function (): void {
    $this->actingAs($this->members['Head of Department']);

    Livewire::test(Schemes::class)->assertOk()->assertDontSee(__('ui.grading.create'));
    expect(fn () => app(CloneSchemeTemplate::class)->handle('cbc-4-level', 'x'))->toThrow(AuthorizationException::class);
});

it('keeps the page from a subject teacher', function (): void {
    $this->actingAs($this->members['Subject Teacher']);

    Livewire::test(Schemes::class)->assertForbidden();
});

it('creates, edits and publishes from the page', function (): void {
    Livewire::test(Schemes::class)
        ->set('template', 'cbc-8-level-kjsea')
        ->set('newName', 'Junior school')
        ->call('create')
        ->set('form.weighting.0', '50')
        ->call('save')
        ->assertHasErrors('scheme')
        ->set('form.weighting.0', '60')
        ->call('publish')
        ->assertHasErrors('scheme')
        ->set('confirmed', true)
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSee(__('ui.grading.published'));

    expect(GradingScheme::query()->sole()->isPublished())->toBeTrue();
});

it('cannot reach another school\'s scheme', function (): void {
    $other = Tenant::factory()->create();
    $foreign = Tenancy::run($other->id, fn () => GradingScheme::factory()->create());

    Livewire::test(Schemes::class)->call('edit', $foreign->id)->assertNotFound();

    expect(GradingScheme::query()->count())->toBe(0);
});
