<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Consent\Actions\GiveConsent;
use App\Domain\Consent\Actions\WithdrawConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Learners\Actions\SaveLearnerPhoto;
use App\Domain\Learners\IdCards;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\Models\SavedView;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Learners\Index;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

beforeEach(function (): void {
    Storage::fake('local');
    $this->a = Tenant::factory()->create(['slug' => 'find-a', 'name' => 'Find School Alpha']);
    $this->b = Tenant::factory()->create(['slug' => 'find-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    Tenancy::run($this->b->id, fn () => Learner::factory()->create(['first_name' => 'Amina', 'last_name' => 'Elsewhere', 'admission_no' => 'B-1']));

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'find-a']);
    $this->users = [];
    foreach (['Registrar', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }

    $membership = SchoolMembership::query()->where('user_id', $this->users['Class Teacher']->id)->sole();
    $this->class = ClassGroup::factory()->create(['class_teacher_membership_id' => $membership->id]);
    $this->amina = Learner::factory()->create(['first_name' => 'Amina', 'middle_name' => null, 'last_name' => 'Barasa', 'admission_no' => 'A-100', 'gender' => 'female', 'upi' => 'UPI777']);
    $this->brian = Learner::factory()->create(['first_name' => 'Brian', 'middle_name' => null, 'last_name' => 'Barasa', 'admission_no' => 'A-200', 'gender' => 'male', 'status' => 'withdrawn']);
    Enrolment::factory()->create(['learner_id' => $this->amina->id, 'class_group_id' => $this->class->id, 'academic_year_id' => $this->class->academic_year_id]);
    $this->actingAs($this->users['Registrar']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('search', function (): void {
    it('matches by the start of a name, full name either way round, admission number or UPI', function (string $term): void {
        Livewire::test(Index::class)->set('search', $term)->assertSee('A-100')->assertDontSee('A-200')->assertDontSee('B-1');
    })->with(['Amin', 'Amina Bar', 'Barasa Amina', 'A-10', 'UPI7']);

    it('filters by status, gender, class and level, together with the search', function (): void {
        Livewire::test(Index::class)->set('search', 'Barasa')->assertSee('A-100')->assertSee('A-200')
            ->set('status', 'withdrawn')->assertDontSee('A-100')->assertSee('A-200')
            ->call('clearFilters')->set('gender', 'female')->assertSee('A-100')->assertDontSee('A-200')
            ->call('clearFilters')->set('class', $this->class->id)->assertSee('A-100')->assertDontSee('A-200')
            ->call('clearFilters')->set('level', $this->class->level_id)->set('search', 'Bar')->assertSee('A-100')->assertDontSee('A-200');
    });

    it('never widens what a class teacher may see', function (): void {
        $this->actingAs($this->users['Class Teacher']);

        Livewire::test(Index::class)->set('search', 'Barasa')->assertSee('A-100')->assertDontSee('A-200')
            ->set('search', '')->set('status', 'withdrawn')->assertDontSee('A-200');
    });
});

describe('saved views', function (): void {
    it('saves, applies, replaces and deletes a person\'s own views', function (): void {
        $screen = Livewire::test(Index::class)->set('status', 'withdrawn')->set('viewName', 'Leavers')->call('saveView')->assertHasNoErrors();
        $view = SavedView::query()->sole();

        expect($view->filters)->toBe(['status' => 'withdrawn']);

        $screen->call('clearFilters')->call('applyView', $view->id)->assertSet('status', 'withdrawn')
            ->set('gender', 'male')->set('viewName', 'Leavers')->call('saveView');
        expect(SavedView::query()->sole()->filters)->toEqual(['status' => 'withdrawn', 'gender' => 'male']);

        $screen->call('deleteView', $view->id);
        expect(SavedView::query()->count())->toBe(0);
    });

    it('needs a name, and keeps views private to their owner and school', function (): void {
        Livewire::test(Index::class)->set('status', 'active')->call('saveView')->assertHasErrors('name');

        $theirs = SavedView::factory()->create(['user_id' => $this->users['Class Teacher']->id, 'name' => 'Teacher view']);
        $foreign = Tenancy::run($this->b->id, fn () => SavedView::factory()->create(['user_id' => $this->users['Registrar']->id]));

        Livewire::test(Index::class)->assertDontSee('Teacher view')
            ->call('applyView', $theirs->id)->assertStatus(404);
        Livewire::test(Index::class)->call('deleteView', $theirs->id)->assertStatus(404);
        Livewire::test(Index::class)->call('applyView', $foreign->id)->assertStatus(404);
    });
});

describe('ID cards', function (): void {
    beforeEach(function (): void {
        Pdf::fake();
        $guardian = Guardian::factory()->create();
        LearnerGuardian::factory()->create(['learner_id' => $this->amina->id, 'guardian_id' => $guardian->id]);
        $this->consent = app(GiveConsent::class)->handle($this->amina, ConsentPurpose::Photo, $guardian->id, '2026-12-01');
        app(SaveLearnerPhoto::class)->handle($this->amina, UploadedFile::fake()->image('face.jpg', 300, 400));
    });

    it('carries the photo only while consent is open, and records that it was made', function (): void {
        $with = app(IdCards::class)->data(collect([$this->amina->fresh()]));
        app(WithdrawConsent::class)->handle($this->consent);
        $without = app(IdCards::class)->data(collect([$this->amina->fresh()]));

        expect($with['cards'][0]['photo'])->toStartWith('data:image/jpeg;base64,')
            ->and($without['cards'][0]['photo'])->toBeNull()
            ->and($without['cards'][0]['qr'])->toStartWith('data:image/svg+xml;base64,')
            ->and(view('pdf.id-cards', $without + ['sheet' => false])->render())->toContain('Find School Alpha', 'A-100', 'Amina Barasa', 'No photo')->not->toContain('data:image/jpeg')
            ->and(AuditLog::query()->where('action', 'learner.id_card_generated')->count())->toBe(2);
    });

    it('prints one card or a class sheet, leaving out learners who have left', function (): void {
        $this->get("http://find-a.localhost/learners/{$this->amina->id}/id-card")->assertOk();
        Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->viewName === 'pdf.id-cards' && count($pdf->viewData['cards']) === 1);

        $this->get("http://find-a.localhost/learners/{$this->brian->id}/id-card")->assertNotFound();
        $this->get("http://find-a.localhost/classes/{$this->class->id}/id-cards")->assertOk();
    });

    it('is for people who manage learners', function (): void {
        $this->actingAs($this->users['Class Teacher']);

        $this->get("http://find-a.localhost/learners/{$this->amina->id}/id-card")->assertForbidden();
        $this->get("http://find-a.localhost/classes/{$this->class->id}/id-cards")->assertForbidden();
    });
});
