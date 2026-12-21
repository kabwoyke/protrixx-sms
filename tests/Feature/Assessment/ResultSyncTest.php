<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\ChangeAssessmentStatus;
use App\Domain\Assessment\Actions\DeleteAssessment;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Assessment\Actions\PublishScheme;
use App\Domain\Assessment\Actions\StartSchemeVersion;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\AssessmentEvent;
use App\Domain\Assessment\Models\AssessmentResult;
use App\Domain\Assessment\Models\GradingScheme;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Curriculum\Models\SubjectAllocation;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'sync-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies' => 'dos', 'Subject Teacher' => 'mine', 'Class Teacher' => 'other'] as $role => $key) {
        $user = User::factory()->create(['name' => 'Test '.$key]);
        $this->members[$key] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
    }

    $class = ClassGroup::factory()->create();
    $term = Term::factory()->create(['academic_year_id' => $class->academic_year_id, 'starts_on' => '2031-01-06', 'ends_on' => '2031-04-04']);
    $allocation = SubjectAllocation::factory()->create(['class_group_id' => $class->id, 'teacher_membership_id' => $this->members['mine']->id]);
    $this->assessment = Assessment::factory()->create(['allocation_id' => $allocation->id, 'term_id' => $term->id, 'out_of' => 30, 'grading_scheme_id' => GradingScheme::factory()->published()]);
    $this->learner = Learner::factory()->create();
    Enrolment::factory()->create(['learner_id' => $this->learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id, 'started_on' => '2031-01-06']);
    $this->actingAs($this->members['mine']->user);
});

function change(array $with = []): array
{
    return $with + ['key' => (string) Str::uuid(), 'learner_id' => test()->learner->id, 'score' => '20', 'level' => null, 'absent' => false, 'base_revision' => 0];
}

function syncUrl(string $suffix = '', ?string $id = null): string
{
    $test = test();

    return 'http://'.$test->school->slug.'.'.config('protrixx.central_domain').'/api/v1/sync/assessments/'.($id ?? $test->assessment->id).$suffix;
}

function push(array ...$changes)
{
    return test()->postJson(syncUrl('/results'), ['changes' => $changes]);
}

it('computes the level on the server, whatever the device claims', function (): void {
    push(change(['level' => null, 'points' => '99', 'percent' => '1']))->assertOk()
        ->assertJsonPath('data.results.0.status', 'applied')
        ->assertJsonPath('data.results.0.entry.percent', '67')
        ->assertJsonPath('data.results.0.entry.level', 'HIGH')
        ->assertJsonPath('data.results.0.entry.points', '2');
});

it('changes nothing when the same change is sent again', function (): void {
    $sent = change();
    push($sent)->assertOk();
    push($sent)->assertOk()->assertJsonPath('data.results.0.status', 'applied');

    expect(AssessmentResult::query()->sole()->revision)->toBe(1);

    push(['score' => '1'] + $sent)->assertJsonPath('data.results.0.code', 'key_reused');
    expect(AssessmentResult::query()->sole()->score)->toBe('20');
});

it('lets the later of two unseen edits win and keeps the other for review', function (): void {
    push(change(['score' => '10']));
    push(change(['score' => '25']))->assertJsonPath('data.results.0.status', 'conflict')
        ->assertJsonPath('data.results.0.entry.conflict.score', '10');

    expect(fn () => app(ChangeAssessmentStatus::class)->submit($this->assessment))->toThrow(ValidationException::class);

    // Settling it: the same value, sent having seen the newest.
    push(change(['score' => '25', 'base_revision' => 2]))->assertJsonPath('data.results.0.entry.conflict', null);
    app(ChangeAssessmentStatus::class)->submit($this->assessment);
});

it('refuses values that do not fit, one change at a time', function (): void {
    push(change(['score' => '31']), change(['score' => null, 'level' => 'HIGH']), change(['learner_id' => Learner::factory()->create()->id]), change(['score' => null, 'absent' => true]))
        ->assertOk()
        ->assertJsonPath('data.results.0.code', 'out_of_range')
        ->assertJsonPath('data.results.1.code', 'wrong_kind')
        ->assertJsonPath('data.results.2.code', 'not_on_list')
        ->assertJsonPath('data.results.3.status', 'applied');

    push(['key' => 'x'])->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');
});

it('accepts no change once submitted or locked, and records who unlocked it and why', function (): void {
    push(change());
    app(ChangeAssessmentStatus::class)->submit($this->assessment);
    push(change(['score' => '1', 'base_revision' => 1]))->assertJsonPath('data.results.0.code', 'closed')->assertJsonPath('data.status', 'submitted');

    $this->actingAs($this->members['dos']->user);
    app(ChangeAssessmentStatus::class)->lock($this->assessment);
    expect(fn () => app(ChangeAssessmentStatus::class)->unlock($this->assessment, ' '))->toThrow(ValidationException::class);
    app(ChangeAssessmentStatus::class)->unlock($this->assessment, 'Wrong total used');

    expect(AssessmentEvent::query()->orderBy('created_at')->pluck('action')->all())->toBe(['submitted', 'locked', 'unlocked'])
        ->and(fn () => DB::table('assessment_events')->update(['reason' => 'x']))->toThrow(QueryException::class)
        ->and(fn () => app(DeleteAssessment::class)->handle($this->assessment))->toThrow(ValidationException::class);
});

it('will not let someone unlock their own submission', function (): void {
    $this->actingAs($this->members['dos']->user);
    app(ChangeAssessmentStatus::class)->submit($this->assessment);

    expect(fn () => app(ChangeAssessmentStatus::class)->unlock($this->assessment, 'My own mistake'))->toThrow(ValidationException::class);
});

it('gives the grid names and admission numbers, and nothing else about a learner', function (): void {
    $data = $this->getJson(syncUrl())->assertOk()->json('data');

    expect(array_keys($data['learners'][0]))->toBe(['id', 'admission_no', 'name'])
        ->and($data['assessment']['out_of'])->toBe(30);
});

it('answers only the allocated teacher or a manager', function (): void {
    $this->actingAs($this->members['other']->user);

    $this->getJson(syncUrl())->assertNotFound();
    push(change())->assertNotFound();
    expect(AssessmentResult::query()->count())->toBe(0);
});

it('includes results in a learner\'s data and removes them on erasure', function (): void {
    push(change());

    expect(app(LearnerResults::class)->export($this->learner->id))->toHaveCount(1);

    app(LearnerResults::class)->erase($this->learner->id);
    expect(AssessmentResult::query()->count())->toBe(0);
});

it('keeps stored results and their scheme when a newer version is published', function (): void {
    push(change());
    $pinned = $this->assessment->scheme;
    $this->actingAs($this->members['dos']->user);

    $draft = app(StartSchemeVersion::class)->handle($pinned);
    $definition = $draft->definition;
    $definition['bands'][0]['max'] = '79';
    $definition['bands'][1]['min'] = '80';
    $draft->fill(['definition' => $definition])->save();
    app(PublishScheme::class)->handle($draft, true);

    $this->actingAs($this->members['mine']->user);

    expect($this->assessment->fresh()->grading_scheme_id)->toBe($pinned->id)
        ->and(AssessmentResult::query()->sole()->level)->toBe('HIGH');
    push(change(['base_revision' => 1]))->assertJsonPath('data.results.0.entry.level', 'HIGH');
});

it('serves a mark page holding no learner data, to those who may enter marks', function (): void {
    $url = route('assessments.marks', $this->assessment->id);

    $this->get($url)->assertOk()->assertSee($this->assessment->title)->assertDontSee($this->learner->admission_no);

    $this->actingAs($this->members['other']->user);
    $this->get($url)->assertNotFound();
});

it('records an exempt learner, apart from absent and from zero', function (): void {
    push(change(['score' => null, 'exempt' => true]))->assertOk()->assertJsonPath('data.results.0.entry.exempt', true)->assertJsonPath('data.results.0.entry.absent', false);

    $row = AssessmentResult::query()->sole();
    expect($row->is_exempt)->toBeTrue()->and($row->score)->toBeNull();
});

it('refuses an exempt entry that also has a mark or an absence', function (): void {
    push(change(['exempt' => true]), change(['score' => null, 'absent' => true, 'exempt' => true]))
        ->assertOk()
        ->assertJsonPath('data.results.0.code', 'exempt_with_value')
        ->assertJsonPath('data.results.1.code', 'exempt_with_value');
});

it('matches a retry of a change first sent without the exempt field', function (): void {
    $sent = change();
    push($sent)->assertJsonPath('data.results.0.status', 'applied');

    push($sent + ['exempt' => false])->assertJsonPath('data.results.0.status', 'applied');
});
