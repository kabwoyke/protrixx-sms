<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Admissions\Actions\AdmitApplicant;
use App\Domain\Admissions\Actions\DeclineApplication;
use App\Domain\Admissions\Actions\SaveApplication;
use App\Domain\Admissions\Actions\ScheduleInterview;
use App\Domain\Admissions\AdmissionLetter;
use App\Domain\Admissions\ApplicationStatus;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use App\Livewire\Tenant\Admissions\Form;
use App\Livewire\Tenant\Admissions\Show;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'admit-a', 'name' => 'Admit School Alpha']);
    $this->b = Tenant::factory()->create(['slug' => 'admit-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'admit-a']);
    $this->users = [];
    foreach (['Registrar', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }

    $this->year = AcademicYear::factory()->create(['year' => 2030, 'starts_on' => '2030-01-06', 'ends_on' => '2030-10-25']);
    Term::factory()->create(['academic_year_id' => $this->year->id, 'number' => 1, 'starts_on' => '2030-01-06', 'ends_on' => '2030-04-04']);
    $this->grade1 = Level::factory()->create(['code' => 'grade_1', 'name' => 'Grade 1', 'position' => 3]);
    $this->grade10 = Level::factory()->create(['code' => 'grade_10', 'name' => 'Grade 10', 'position' => 12]);
    $this->class = ClassGroup::factory()->create(['level_id' => $this->grade1->id, 'academic_year_id' => $this->year->id]);
    $this->actingAs($this->users['Registrar']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

/** @param array<string, mixed> $overrides */
function application(array $overrides = []): AdmissionApplication
{
    return app(SaveApplication::class)->handle(array_merge([
        'academic_year_id' => test()->year->id, 'level_id' => test()->grade1->id,
        'first_name' => 'Neema', 'last_name' => 'Wanjiru', 'gender' => 'female', 'date_of_birth' => '2023-02-11',
        'guardian_name' => 'Grace Wanjiru', 'guardian_phone' => '0700000123', 'relationship' => 'mother', 'preferred_language' => 'en',
    ], $overrides));
}

describe('applications', function (): void {
    it('starts as applied with the phone in one format', function (): void {
        $application = application();

        expect($application->status)->toBe(ApplicationStatus::Applied)->and($application->guardian_phone)->toBe('+254700000123');
    });

    it('keeps pathway and combination for Grade 10 intake only', function (): void {
        $junior = application(['pathway' => 'stem', 'subject_combination' => 'A, B, C']);
        $senior = application(['level_id' => $this->grade10->id, 'pathway' => 'stem', 'subject_combination' => 'A, B, C']);

        expect([$junior->pathway, $junior->subject_combination])->toBe([null, null])
            ->and([$senior->pathway, $senior->subject_combination])->toBe(['stem', 'A, B, C']);
    });

    it('refuses bad input', function (array $input): void {
        expect(fn () => application($input))->toThrow(ValidationException::class);
    })->with([
        'phone' => [['guardian_phone' => '12']],
        'pathway' => [['pathway' => 'made-up']],
        'no name' => [['first_name' => '']],
    ]);

    it('moves to interview, then declines, and is then closed for good', function (): void {
        $application = application();
        app(ScheduleInterview::class)->handle($application, '2029-11-20', 'Placement test');
        expect($application->status)->toBe(ApplicationStatus::Interview);

        app(DeclineApplication::class)->handle($application, 'No space');

        expect($application->status)->toBe(ApplicationStatus::Declined)
            ->and(fn () => app(AdmitApplicant::class)->handle($application))->toThrow(ValidationException::class)
            ->and(fn () => app(ScheduleInterview::class)->handle($application, '2029-12-01', null))->toThrow(ValidationException::class)
            ->and(fn () => application(['first_name' => 'X']) && app(SaveApplication::class)->handle([], $application))->toThrow(ValidationException::class);
    });
});

describe('admitting', function (): void {
    it('creates the learner, the guardian link and the enrolment, once', function (): void {
        $application = application();

        $learner = app(AdmitApplicant::class)->handle($application, $this->class->id);

        expect($learner->admission_no)->toBe('0001')
            ->and(LearnerGuardian::query()->sole()->is_primary_payer)->toBeTrue()
            ->and(Enrolment::query()->sole()->class_group_id)->toBe($this->class->id)
            ->and($application->fresh()->learner_id)->toBe($learner->id)
            ->and(fn () => app(AdmitApplicant::class)->handle($application))->toThrow(ValidationException::class)
            ->and(Learner::query()->count())->toBe(1);
    });

    it('stops at a likely duplicate unless told it is another child', function (): void {
        app(AdmitApplicant::class)->handle(application());
        $second = application();

        expect(fn () => app(AdmitApplicant::class)->handle($second))->toThrow(ValidationException::class);
        app(AdmitApplicant::class)->handle($second, null, true);

        expect(Learner::query()->count())->toBe(2)->and(Guardian::query()->count())->toBe(1);
    });

    it('creates nothing when the chosen class does not fit', function (): void {
        $application = application(['level_id' => $this->grade10->id]);

        expect(fn () => app(AdmitApplicant::class)->handle($application, $this->class->id))->toThrow(ValidationException::class)
            ->and(Learner::query()->count())->toBe(0)
            ->and($application->fresh()->status)->toBe(ApplicationStatus::Applied);
    });

    it('keeps a known guardian\'s email when a later form leaves it blank', function (): void {
        app(AdmitApplicant::class)->handle(application(['guardian_email' => 'grace@example.test']));
        app(AdmitApplicant::class)->handle(application(['first_name' => 'Tumaini']));

        expect(Guardian::query()->sole()->email)->toBe('grace@example.test');
    });
});

describe('the letter', function (): void {
    it('is offered only once admitted, with the school and learner on it', function (): void {
        Pdf::fake();
        $application = application();
        $url = "http://admit-a.localhost/admissions/{$application->id}/letter";

        $this->get($url)->assertNotFound();
        $learner = app(AdmitApplicant::class)->handle($application);
        $this->get($url)->assertOk();

        Pdf::assertRespondedWithPdf(fn (PdfBuilder $pdf): bool => $pdf->viewName === 'pdf.admission-letter' && $pdf->viewData['application']->is($application));

        $html = view('pdf.admission-letter', app(AdmissionLetter::class)->data($application->fresh()))->render();
        expect($html)->toContain('Admit School Alpha', $learner->admission_no, 'Neema', 'Grade 1', '06 Jan 2030');
    });

    it('is written in the guardian\'s language', function (): void {
        $application = application(['preferred_language' => 'sw']);
        app(AdmitApplicant::class)->handle($application);

        expect(view('pdf.admission-letter', app(AdmissionLetter::class)->data($application->fresh()))->render())->toContain('Barua ya kukubaliwa shuleni');
    });
});

describe('access and screens', function (): void {
    it('is closed without admissions:manage', function (): void {
        $application = application();
        $this->actingAs($this->users['Class Teacher']);

        expect(fn () => application())->toThrow(AuthorizationException::class)
            ->and(fn () => app(AdmitApplicant::class)->handle($application))->toThrow(AuthorizationException::class)
            ->and(fn () => app(DeclineApplication::class)->handle($application, null))->toThrow(AuthorizationException::class);
        Livewire::test(Show::class, ['application' => $application])->assertForbidden();
    });

    it('cannot use another school\'s year, level or application', function (): void {
        $foreign = Tenancy::run($this->b->id, fn () => AdmissionApplication::factory()->create());

        expect(fn () => application(['level_id' => $foreign->level_id]))->toThrow(ValidationException::class)
            ->and(fn () => application(['academic_year_id' => $foreign->academic_year_id]))->toThrow(ValidationException::class)
            ->and(AdmissionApplication::query()->find($foreign->id))->toBeNull();
    });

    it('records an application and admits it from the screens', function (): void {
        Livewire::test(Form::class)
            ->set('level_id', $this->grade1->id)->set('first_name', 'Neema')->set('last_name', 'Wanjiru')->set('gender', 'female')
            ->set('date_of_birth', '2023-02-11')->set('guardian_name', 'Grace Wanjiru')->set('guardian_phone', '0700000123')
            ->call('save')->assertHasNoErrors();

        Livewire::test(Show::class, ['application' => AdmissionApplication::query()->sole()])
            ->set('classGroupId', $this->class->id)
            ->call('admit')->assertHasNoErrors()
            ->assertSee('Download admission letter');

        expect(Enrolment::query()->count())->toBe(1);
    });
});
