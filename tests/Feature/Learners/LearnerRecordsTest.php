<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Actions\GenerateAdmissionNumber;
use App\Domain\Learners\Actions\SaveGuardian;
use App\Domain\Learners\Actions\SaveLearner;
use App\Domain\Learners\Actions\SaveMedicalNote;
use App\Domain\Learners\Actions\UploadLearnerDocument;
use App\Domain\Learners\Actions\ViewMedicalNote;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\Models\LearnerMedicalNote;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Livewire\Tenant\Learners\Form as LearnerForm;
use App\Livewire\Tenant\Learners\Index as LearnerIndex;
use App\Livewire\Tenant\Learners\Show as LearnerShow;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/** @return array<string, mixed> */
function learnerInput(array $overrides = []): array
{
    return array_merge(['first_name' => 'Amani', 'last_name' => 'Kamau', 'gender' => 'male', 'date_of_birth' => '2016-03-04'], $overrides);
}

/** Puts the learner in a class whose class teacher is this user, which is what lets them see the learner. */
function placeInClassOf(User $teacher, Learner $learner): void
{
    $membership = SchoolMembership::query()->where('user_id', $teacher->id)->sole();
    $class = ClassGroup::query()->where('class_teacher_membership_id', $membership->id)->first()
        ?? ClassGroup::factory()->create(['class_teacher_membership_id' => $membership->id]);
    Enrolment::factory()->create(['learner_id' => $learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id]);
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->a = Tenant::factory()->create(['slug' => 'learners-a']);
    $this->b = Tenant::factory()->create(['slug' => 'learners-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'learners-a']);
    $this->users = [];
    foreach (['Registrar', 'Class Teacher', 'Nurse', 'Librarian'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

describe('admission numbers', function (): void {
    it('counts up in the default format and in a school format with the year', function (): void {
        $generate = app(GenerateAdmissionNumber::class);

        expect($generate->handle(2027))->toBe('0001')->and($generate->handle(2027))->toBe('0002');

        app(SetTenantSetting::class)->handle(SettingCatalogue::ADMISSION_NUMBER_FORMAT, '{YYYY}/{NNN}');

        expect(app(GenerateAdmissionNumber::class)->handle(2027))->toBe('2027/001')
            ->and(app(GenerateAdmissionNumber::class)->handle(2028))->toBe('2028/001');
    });

    it('skips numbers typed in by hand and never reuses a deleted learner\'s number', function (): void {
        Learner::factory()->create(['admission_no' => '0001']);
        Learner::factory()->create(['admission_no' => '0002'])->delete();

        expect(app(GenerateAdmissionNumber::class)->handle(2027))->toBe('0003');
    });

    it('keeps each school\'s sequence separate', function (): void {
        app(GenerateAdmissionNumber::class)->handle(2027);

        expect(Tenancy::run($this->b->id, fn () => app(GenerateAdmissionNumber::class)->handle(2027)))->toBe('0001');
    });

    it('refuses a format with no running number or odd characters', function (string $format): void {
        expect(fn () => app(SetTenantSetting::class)->handle(SettingCatalogue::ADMISSION_NUMBER_FORMAT, $format))->toThrow(ValidationException::class);
    })->with(['{YYYY}', 'ADM', '{NNNN}<b>', '{NNNNNNNNN}']);
});

describe('saving a learner', function (): void {
    it('generates an admission number and ignores a status passed in', function (): void {
        $learner = app(SaveLearner::class)->handle(learnerInput(['status' => 'graduated', 'special_needs' => ['hearing', 'hearing']]));

        expect($learner->admission_no)->toBe('0001')->and($learner->status)->toBe('active')->and($learner->special_needs)->toBe(['hearing']);
    });

    it('keeps identifiers unique within a school but lets another school reuse them', function (): void {
        app(SaveLearner::class)->handle(learnerInput(['upi' => 'UPI-1', 'admission_no' => 'A-1']));

        expect(fn () => app(SaveLearner::class)->handle(learnerInput(['upi' => 'UPI-1'])))->toThrow(ValidationException::class)
            ->and(fn () => app(SaveLearner::class)->handle(learnerInput(['admission_no' => 'A-1'])))->toThrow(ValidationException::class);

        Tenancy::run($this->b->id, fn () => app(SaveLearner::class)->handle(learnerInput(['upi' => 'UPI-1', 'admission_no' => 'A-1'])));
        expect(Tenancy::run($this->b->id, fn () => Learner::query()->count()))->toBe(1);
    });

    it('lets two learners have no UPI at all', function (): void {
        app(SaveLearner::class)->handle(learnerInput());
        app(SaveLearner::class)->handle(learnerInput(['first_name' => 'Zawadi']));

        expect(Learner::query()->count())->toBe(2);
    });

    it('rejects a future birth date, an unknown county and an unknown need', function (array $bad): void {
        expect(fn () => app(SaveLearner::class)->handle(learnerInput($bad)))->toThrow(ValidationException::class);
    })->with([
        'future date' => [['date_of_birth' => '2999-01-01']],
        'county' => [['county' => 'Atlantis']],
        'need' => [['special_needs' => ['flying']]],
        'gender' => [['gender' => 'robot']],
    ]);

    it('updates in place without changing the admission number', function (): void {
        $learner = app(SaveLearner::class)->handle(learnerInput());
        $updated = app(SaveLearner::class)->handle(learnerInput(['first_name' => 'Baraka']), $learner);

        expect($updated->first_name)->toBe('Baraka')->and($updated->admission_no)->toBe($learner->admission_no);
    });
});

describe('guardians', function (): void {
    it('reuses a guardian with the same phone across learners and normalises the number', function (): void {
        $one = Learner::factory()->create();
        $two = Learner::factory()->create();
        $input = ['name' => 'Mary Kamau', 'phone' => '0700 000 011', 'preferred_language' => 'sw', 'relationship' => 'mother'];

        $first = app(SaveGuardian::class)->handle($one, $input);
        $second = app(SaveGuardian::class)->handle($two, $input);

        expect($first->guardian->phone)->toBe('+254700000011')->and($second->guardian_id)->toBe($first->guardian_id)
            ->and(Guardian::query()->count())->toBe(1)->and(LearnerGuardian::query()->count())->toBe(2);
    });

    it('allows one primary payer per learner', function (): void {
        $learner = Learner::factory()->create();
        $base = ['preferred_language' => 'en', 'relationship' => 'guardian'];

        $mum = app(SaveGuardian::class)->handle($learner, $base + ['name' => 'Mum', 'phone' => '0700000021', 'is_primary_payer' => true]);
        app(SaveGuardian::class)->handle($learner, $base + ['name' => 'Dad', 'phone' => '0700000022', 'is_primary_payer' => true]);

        expect($mum->fresh()->is_primary_payer)->toBeFalse()
            ->and(LearnerGuardian::query()->where('learner_id', $learner->id)->where('is_primary_payer', true)->count())->toBe(1);
    });

    it('rejects a phone number that is not Kenyan-valid and an unknown relationship', function (): void {
        $learner = Learner::factory()->create();
        $ok = ['name' => 'X', 'preferred_language' => 'en', 'relationship' => 'mother'];

        expect(fn () => app(SaveGuardian::class)->handle($learner, $ok + ['phone' => '12']))->toThrow(ValidationException::class)
            ->and(fn () => app(SaveGuardian::class)->handle($learner, ['relationship' => 'cousin-twice-removed'] + $ok))->toThrow(ValidationException::class);
    });
});

describe('documents', function (): void {
    it('stores a document privately under the school\'s own path', function (): void {
        $learner = Learner::factory()->create();
        $document = app(UploadLearnerDocument::class)->handle($learner, UploadedFile::fake()->create('birth cert.pdf', 100, 'application/pdf'), 'birth_certificate');

        expect($document->path)->toStartWith("tenants/{$this->a->id}/learners/{$learner->id}/documents/");
        Storage::disk('local')->assertExists($document->path);
    });

    it('refuses scripts, oversized files and unknown types', function (): void {
        $learner = Learner::factory()->create();
        $store = app(UploadLearnerDocument::class);

        expect(fn () => $store->handle($learner, UploadedFile::fake()->create('x.php', 1, 'text/x-php'), 'other'))->toThrow(ValidationException::class)
            ->and(fn () => $store->handle($learner, UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'), 'other'))->toThrow(ValidationException::class)
            ->and(fn () => $store->handle($learner, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'passport'))->toThrow(ValidationException::class);
    });

    it('serves a download only to someone who may view, and not across schools or learners', function (): void {
        $learner = Learner::factory()->create();
        $other = Learner::factory()->create();
        $document = app(UploadLearnerDocument::class)->handle($learner, UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'other');
        $foreign = Tenancy::run($this->b->id, fn () => LearnerDocument::factory()->create());
        $url = fn (Learner $l, LearnerDocument $d): string => "http://learners-a.localhost/learners/{$l->id}/documents/{$d->id}";

        $this->actingAs($this->users['Class Teacher'])->get($url($learner, $document))->assertNotFound();
        placeInClassOf($this->users['Class Teacher'], $learner);
        $this->actingAs($this->users['Class Teacher'])->get($url($learner, $document))->assertOk();
        $this->actingAs($this->users['Librarian'])->get($url($learner, $document))->assertForbidden();
        $this->actingAs($this->users['Registrar'])->get($url($other, $document))->assertNotFound();
        $this->actingAs($this->users['Registrar'])->get($url($learner, $foreign))->assertNotFound();
    });
});

describe('medical alerts', function (): void {
    it('are encrypted at rest, readable only through the logged action, and kept out of the audit trail', function (): void {
        $learner = Learner::factory()->create();
        $this->actingAs($this->users['Nurse']);

        app(SaveMedicalNote::class)->handle($learner, 'Severe peanut allergy, carries an EpiPen');

        expect(DB::table('learner_medical_notes')->value('alerts'))->not->toContain('peanut')
            ->and(app(ViewMedicalNote::class)->handle($learner))->toBe('Severe peanut allergy, carries an EpiPen')
            ->and(AuditLog::query()->where('action', 'learner.medical_viewed')->count())->toBe(1)
            ->and(json_encode(AuditLog::query()->get()->toArray()))->not->toContain('peanut');
    });

    it('refuse everyone without the ability, even through the action directly', function (string $role): void {
        $learner = Learner::factory()->create();
        LearnerMedicalNote::query()->create(['learner_id' => $learner->id, 'alerts' => 'secret']);
        $this->actingAs($this->users[$role]);

        expect(fn () => app(ViewMedicalNote::class)->handle($learner))->toThrow(AuthorizationException::class)
            ->and(fn () => app(SaveMedicalNote::class)->handle($learner, 'x'))->toThrow(AuthorizationException::class);
    })->with(['Registrar', 'Class Teacher', 'Librarian']);

    it('clearing the text removes the note and says so in the log', function (): void {
        $learner = Learner::factory()->create();
        $this->actingAs($this->users['Nurse']);
        app(SaveMedicalNote::class)->handle($learner, 'Asthma');
        app(SaveMedicalNote::class)->handle($learner, '   ');

        expect(LearnerMedicalNote::query()->count())->toBe(0)->and(AuditLog::query()->where('action', 'learner.medical_cleared')->exists())->toBeTrue();
    });
});

describe('the screens', function (): void {
    it('lets a registrar add a learner, with the next number, and a teacher only read', function (): void {
        Livewire::actingAs($this->users['Registrar'])->test(LearnerForm::class)
            ->set('first_name', 'Amani')->set('last_name', 'Kamau')->set('gender', 'male')->set('date_of_birth', '2016-03-04')
            ->call('save')->assertHasNoErrors();

        expect(Learner::query()->value('admission_no'))->toBe('0001');

        Livewire::actingAs($this->users['Class Teacher'])->test(LearnerForm::class)->assertForbidden();
        placeInClassOf($this->users['Class Teacher'], Learner::query()->sole());
        $this->actingAs($this->users['Class Teacher'])->get('http://learners-a.localhost/learners')->assertOk()->assertSee('Kamau');
        $this->actingAs($this->users['Librarian'])->get('http://learners-a.localhost/learners')->assertForbidden();
    });

    it('shows validation errors in the form', function (): void {
        Livewire::actingAs($this->users['Registrar'])->test(LearnerForm::class)->call('save')->assertHasErrors(['first_name', 'last_name', 'gender', 'date_of_birth']);
    });

    it('searches by name or admission number and never shows another school', function (): void {
        Learner::factory()->create(['first_name' => 'Zawadi', 'last_name' => 'Wafula', 'admission_no' => 'ZZ-1']);
        Tenancy::run($this->b->id, fn () => Learner::factory()->create(['first_name' => 'Zawadi', 'last_name' => 'Foreign']));

        Livewire::actingAs($this->users['Registrar'])->test(LearnerIndex::class)
            ->set('search', 'Zaw')->assertSee('Wafula')->assertDontSee('Foreign')
            ->set('search', 'ZZ-')->assertSee('Wafula')
            ->set('search', '%')->assertDontSee('Wafula');
    });

    it('treats another school\'s learner as not found', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => Learner::factory()->create());

        $this->actingAs($this->users['Registrar'])->get("http://learners-a.localhost/learners/{$foreign->id}")->assertNotFound();
        $this->actingAs($this->users['Registrar'])->get("http://learners-a.localhost/learners/{$foreign->id}/edit")->assertNotFound();
    });

    it('cannot be pointed at another learner or another school\'s link from the profile page', function (): void {
        $learner = Learner::factory()->create();
        $foreignLink = Tenancy::run($this->b->id, fn () => LearnerGuardian::factory()->create());
        Livewire::actingAs($this->users['Registrar'])->test(LearnerShow::class, ['learner' => $learner])->call('removeGuardian', $foreignLink->id)->assertNotFound();

        $page = Livewire::actingAs($this->users['Registrar'])->test(LearnerShow::class, ['learner' => $learner]);
        expect(fn () => $page->set('learnerId', Learner::factory()->create()->id))->toThrow(Exception::class);
    });

    it('adds and removes a guardian from the profile and drops an orphaned guardian', function (): void {
        $learner = Learner::factory()->create();

        $page = Livewire::actingAs($this->users['Registrar'])->test(LearnerShow::class, ['learner' => $learner])
            ->call('newGuardian')->set('g_name', 'Mary Kamau')->set('g_phone', '0700000031')->call('saveGuardian')->assertHasNoErrors();

        $link = LearnerGuardian::query()->firstOrFail();
        $page->call('removeGuardian', $link->id);

        expect(LearnerGuardian::query()->count())->toBe(0)->and(Guardian::query()->count())->toBe(0);
    });

    it('keeps medical alerts hidden until the nurse reveals them, and hides the section from others', function (): void {
        $learner = Learner::factory()->create();
        LearnerMedicalNote::query()->create(['learner_id' => $learner->id, 'alerts' => 'Sickle cell trait']);

        Livewire::actingAs($this->users['Nurse'])->test(LearnerShow::class, ['learner' => $learner])
            ->assertDontSee('Sickle cell trait')->call('revealMedical')->assertSet('medicalDraft', 'Sickle cell trait')->assertSet('medicalRevealed', true);
        expect(AuditLog::query()->where('action', 'learner.medical_viewed')->count())->toBe(1);

        Livewire::actingAs($this->users['Registrar'])->test(LearnerShow::class, ['learner' => $learner])
            ->assertDontSee('Sickle cell trait')->assertDontSee(__('ui.learners.reveal_medical'))->call('revealMedical')->assertForbidden();
        Livewire::actingAs($this->users['Nurse'])->test(LearnerShow::class, ['learner' => $learner])->call('saveMedical')->assertForbidden();
    });

    it('uploads a document from the profile page', function (): void {
        $learner = Learner::factory()->create();
        placeInClassOf($this->users['Class Teacher'], $learner);

        Livewire::actingAs($this->users['Registrar'])->test(LearnerShow::class, ['learner' => $learner])
            ->set('upload', UploadedFile::fake()->create('transfer.pdf', 20, 'application/pdf'))->set('docType', 'transfer_letter')->call('uploadDocument')->assertHasNoErrors();

        expect(LearnerDocument::query()->where('type', 'transfer_letter')->count())->toBe(1);
        Livewire::actingAs($this->users['Class Teacher'])->test(LearnerShow::class, ['learner' => $learner])
            ->set('upload', UploadedFile::fake()->create('x.pdf', 20, 'application/pdf'))->call('uploadDocument')->assertForbidden();
    });
});
