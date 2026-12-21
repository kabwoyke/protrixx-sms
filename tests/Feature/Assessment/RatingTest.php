<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Assessment\Models\CommentBankEntry;
use App\Domain\Assessment\Models\LearnerComment;
use App\Domain\Assessment\Models\LearnerRating;
use App\Domain\Assessment\RatingFramework;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Assessment\CommentBank;
use App\Livewire\Tenant\Assessment\Ratings;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'rate-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    $this->members = [];
    foreach (['Director of Studies' => 'dos', 'Class Teacher' => 'mine', 'Subject Teacher' => 'other'] as $role => $key) {
        $user = User::factory()->create(['name' => 'Test '.$key]);
        $this->members[$key] = SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
    }

    $this->class = ClassGroup::factory()->create(['class_teacher_membership_id' => $this->members['mine']->id]);
    $this->term = Term::factory()->create(['academic_year_id' => $this->class->academic_year_id, 'starts_on' => '2031-01-06', 'ends_on' => '2031-04-04']);
    $this->learner = Learner::factory()->create();
    Enrolment::factory()->create(['learner_id' => $this->learner->id, 'class_group_id' => $this->class->id, 'academic_year_id' => $this->class->academic_year_id, 'started_on' => '2031-01-06']);
    $this->actingAs($this->members['mine']->user);
});

it('lets a class teacher rate and comment, and clear again', function (): void {
    $page = Livewire::test(Ratings::class)->assertSet('learner', $this->learner->id)->assertSee('STUB value A')
        ->set('ratings.stub-value-a', 'EE')->set('comment', 'Reads with confidence.')->call('save')->assertHasNoErrors()->assertSet('saved', true);

    expect(LearnerRating::query()->sole()->only(['item_code', 'area', 'rating', 'framework_version']))
        ->toBe(['item_code' => 'stub-value-a', 'area' => 'value', 'rating' => 'EE', 'framework_version' => 'stub-1'])
        ->and(LearnerComment::query()->sole()->body)->toBe('Reads with confidence.');

    Livewire::test(Ratings::class)->assertSet('ratings.stub-value-a', 'EE')->assertSet('comment', 'Reads with confidence.');

    $page->set('ratings.stub-value-a', '')->set('comment', ' ')->call('save')->assertHasNoErrors();
    expect(LearnerRating::query()->count())->toBe(0)->and(LearnerComment::query()->count())->toBe(0);
});

it('keeps the words of a comment out of the audit trail', function (): void {
    Livewire::test(Ratings::class)->set('comment', 'Private words about a child')->call('save');

    $entry = AuditLog::query()->where('action', 'learner_comment.created')->sole();
    expect(json_encode($entry->getAttributes()))->not->toContain('Private words');
});

it('refuses values, items and learners that are not on the lists', function (): void {
    Livewire::test(Ratings::class)->set('ratings.stub-value-a', 'A+')->call('save')->assertHasErrors('ratings.stub-value-a');
    Livewire::test(Ratings::class)->set('ratings.invented', 'EE')->call('save')->assertHasErrors('ratings');

    $stranger = Learner::factory()->create();
    Livewire::test(Ratings::class)->set('comment', 'x')->tap(fn ($page) => $page->instance()->learner = $stranger->id)
        ->call('save');

    expect(LearnerRating::query()->count())->toBe(0)->and(LearnerComment::query()->where('learner_id', $stranger->id)->count())->toBe(0);
});

it('shows a subject teacher no class, and hides 8-4-4 classes', function (): void {
    $this->actingAs($this->members['other']->user);
    Livewire::test(Ratings::class)->assertSet('class', '')->assertDontSee($this->learner->admission_no)
        ->set('class', $this->class->id)->assertSet('class', '')->call('save')->assertNotFound();

    $legacy = ClassGroup::factory()->create(['level_id' => Level::factory()->create(['band' => 'legacy', 'code' => 'f4', 'name' => 'Form 4']), 'class_teacher_membership_id' => $this->members['mine']->id]);
    $this->actingAs($this->members['mine']->user);
    Livewire::test(Ratings::class)->set('class', $legacy->id)->assertSet('class', $this->class->id);
});

it('keeps the comment bank to managers, and lets teachers use it', function (): void {
    Livewire::test(CommentBank::class)->assertForbidden();

    $this->actingAs($this->members['dos']->user);
    Livewire::test(CommentBank::class)->call('add')->assertHasErrors('text_en')
        ->set('english', 'Works well with others.')->set('kiswahili', 'Anashirikiana vyema.')->call('add')->assertHasNoErrors();
    $entry = CommentBankEntry::query()->sole();

    $this->actingAs($this->members['mine']->user);
    Livewire::test(Ratings::class)->call('insert', $entry->id.':sw')->call('insert', $entry->id.':en')
        ->assertSet('comment', 'Anashirikiana vyema. Works well with others.');

    $this->actingAs($this->members['dos']->user);
    Livewire::test(CommentBank::class)->call('delete', $entry->id);
    expect(CommentBankEntry::query()->count())->toBe(0);
});

it('includes ratings and comments in a data export, and erases them', function (): void {
    Livewire::test(Ratings::class)->set('ratings.stub-pci-b', 'AE')->set('comment', 'Test comment.')->call('save');
    $results = app(LearnerResults::class);

    $data = $results->exportRecords($this->learner->id);
    expect($data['ratings'])->toHaveCount(1)->and($data['ratings'][0]['item'])->toBe('STUB contemporary issue B')
        ->and($data['comments'][0]['comment'])->toBe('Test comment.')
        ->and($results->exists(collect([$this->learner->id])))->toBeTrue();

    $results->erase($this->learner->id);
    expect($results->exists(collect([$this->learner->id])))->toBeFalse();
});

it('reads a supplied framework in place of the stub, and refuses a broken one', function (): void {
    $file = tempnam(sys_get_temp_dir(), 'ratings');
    file_put_contents($file, json_encode(['version' => '1', 'scale' => [['code' => 'Y', 'name' => ['en' => 'Yes']], ['code' => 'N', 'name' => ['en' => 'No']]], 'items' => [['code' => 'a', 'area' => 'value', 'name' => ['en' => 'Supplied']]]]));

    $framework = new RatingFramework($file);
    expect($framework->isStub())->toBeFalse()->and($framework->areas())->toBe(['value' => ['a' => 'Supplied']]);

    file_put_contents($file, '{"version":"1"}');
    expect(fn () => (new RatingFramework($file))->version())->toThrow(RuntimeException::class);
    unlink($file);
});
