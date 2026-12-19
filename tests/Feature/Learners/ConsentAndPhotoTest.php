<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Consent\Actions\GiveConsent;
use App\Domain\Consent\Actions\HasConsent;
use App\Domain\Consent\Actions\WithdrawConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Learners\Actions\SaveLearnerPhoto;
use App\Domain\Learners\LearnerPhoto;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Learners\PhotoConsent;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake('local');
    $this->a = Tenant::factory()->create(['slug' => 'consent-a']);
    $this->b = Tenant::factory()->create(['slug' => 'consent-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'consent-a']);
    $this->users = [];
    foreach (['Registrar', 'Class Teacher', 'Librarian'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }

    $this->learner = Learner::factory()->create(['date_of_birth' => now()->subYears(9)->toDateString()]);
    $this->guardian = Guardian::factory()->create();
    LearnerGuardian::factory()->create(['learner_id' => $this->learner->id, 'guardian_id' => $this->guardian->id]);
    $this->actingAs($this->users['Registrar']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

function givePhotoConsent(Learner $learner, ?string $guardianId): Consent
{
    return app(GiveConsent::class)->handle($learner, ConsentPurpose::Photo, $guardianId, '2026-12-01');
}

function storePhoto(Learner $learner, int $width = 900, int $height = 1200): Learner
{
    app(SaveLearnerPhoto::class)->handle($learner, UploadedFile::fake()->image('face.jpg', $width, $height));

    return $learner->fresh();
}

describe('the register', function (): void {
    it('starts with no consent for any purpose', function (ConsentPurpose $purpose): void {
        expect(app(HasConsent::class)->handle($this->learner, $purpose))->toBeFalse();
    })->with(ConsentPurpose::cases());

    it('records who agreed, keeps one open consent per purpose, and keeps history after withdrawal', function (): void {
        $first = givePhotoConsent($this->learner, $this->guardian->id);
        $again = givePhotoConsent($this->learner, $this->guardian->id);

        expect($again->id)->toBe($first->id)
            ->and(app(HasConsent::class)->handle($this->learner, ConsentPurpose::Photo))->toBeTrue()
            ->and(app(HasConsent::class)->handle($this->learner, ConsentPurpose::Sms))->toBeFalse();

        app(WithdrawConsent::class)->handle($first);
        expect(app(HasConsent::class)->handle($this->learner, ConsentPurpose::Photo))->toBeFalse();

        givePhotoConsent($this->learner, $this->guardian->id);
        expect(Consent::query()->count())->toBe(2)
            ->and(AuditLog::query()->whereIn('action', ['consent.created', 'consent.updated'])->count())->toBe(3);
    });

    it('needs a guardian of this learner for a child, and lets an adult agree for themselves', function (): void {
        $stranger = Guardian::factory()->create();

        expect(fn () => givePhotoConsent($this->learner, null))->toThrow(ValidationException::class)
            ->and(fn () => givePhotoConsent($this->learner, $stranger->id))->toThrow(ValidationException::class);

        $adult = Learner::factory()->create(['date_of_birth' => now()->subYears(19)->toDateString()]);
        expect(givePhotoConsent($adult, null)->guardian_id)->toBeNull();
    });

    it('refuses a date in the future', function (): void {
        expect(fn () => app(GiveConsent::class)->handle($this->learner, ConsentPurpose::Photo, $this->guardian->id, now()->addWeek()->toDateString()))
            ->toThrow(ValidationException::class);
    });

    it('is closed to people without consent:manage', function (): void {
        $consent = givePhotoConsent($this->learner, $this->guardian->id);
        $this->actingAs($this->users['Class Teacher']);

        expect(fn () => givePhotoConsent($this->learner, $this->guardian->id))->toThrow(AuthorizationException::class)
            ->and(fn () => app(WithdrawConsent::class)->handle($consent))->toThrow(AuthorizationException::class);
    });
});

describe('the photo', function (): void {
    it('cannot be stored without open photo consent', function (): void {
        app(GiveConsent::class)->handle($this->learner, ConsentPurpose::Sms, $this->guardian->id, '2026-12-01');

        expect(fn () => storePhoto($this->learner))->toThrow(ValidationException::class)
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    });

    it('is redrawn small as a JPEG under the school\'s own folder, replacing the old one', function (): void {
        givePhotoConsent($this->learner, $this->guardian->id);
        $first = storePhoto($this->learner)->photo_path;
        $second = storePhoto($this->learner->fresh())->photo_path;

        [$width, $height, $type] = getimagesizefromstring((string) Storage::disk('local')->get($second));

        expect($second)->toStartWith("tenants/{$this->a->id}/learners/{$this->learner->id}/photo/")
            ->and([$width, $height, $type])->toBe([450, 600, IMAGETYPE_JPEG])
            ->and(Storage::disk('local')->allFiles())->toBe([$second])
            ->and($first)->not->toBe($second);
    });

    it('refuses a file that only pretends to be a picture', function (): void {
        givePhotoConsent($this->learner, $this->guardian->id);
        $fake = UploadedFile::fake()->createWithContent('face.jpg', 'not a picture');

        expect(fn () => app(SaveLearnerPhoto::class)->handle($this->learner, $fake))->toThrow(ValidationException::class);
    });

    it('is served through a signed link only while consent is open', function (): void {
        $consent = givePhotoConsent($this->learner, $this->guardian->id);
        $learner = storePhoto($this->learner);
        $url = app(LearnerPhoto::class)->url($learner);

        $this->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->get(route('learners.photo', $learner))->assertNotFound();

        app(WithdrawConsent::class)->handle($consent);

        expect(app(LearnerPhoto::class)->url($learner))->toBeNull()
            ->and(app(LearnerPhoto::class)->path($learner))->toBeNull();
        $this->get($url)->assertNotFound();
    });

    it('stops working when the link expires, and needs the ability even with a good link', function (): void {
        givePhotoConsent($this->learner, $this->guardian->id);
        $url = app(LearnerPhoto::class)->url(storePhoto($this->learner));

        $this->actingAs($this->users['Librarian'])->get($url)->assertForbidden();

        $this->travel(LearnerPhoto::URL_MINUTES + 1)->minutes();
        $this->actingAs($this->users['Registrar'])->get($url)->assertNotFound();
    });

    it('never appears in the model\'s array form', function (): void {
        givePhotoConsent($this->learner, $this->guardian->id);

        expect(storePhoto($this->learner)->toArray())->not->toHaveKey('photo_path');
    });
});

describe('the screen', function (): void {
    it('records consent, uploads, and hides the picture on withdrawal', function (): void {
        $component = Livewire::test(PhotoConsent::class, ['learnerId' => $this->learner->id])
            ->assertSee('No photo consent')
            ->call('give', 'photo')
            ->assertHasErrors('guardian_id')
            ->set('givenBy', $this->guardian->id)
            ->call('give', 'photo')
            ->assertHasNoErrors()
            ->set('photo', UploadedFile::fake()->image('face.png', 300, 300))
            ->call('uploadPhoto')
            ->assertHasNoErrors()
            ->assertSee('<img', false);

        $component->call('withdraw', Consent::query()->sole()->id)
            ->assertDontSee('<img', false)
            ->assertSee('Delete photo')
            ->call('deletePhoto');

        expect(Storage::disk('local')->allFiles(Learner::query()->whereKey($this->learner->id)->sole()->tenant_id))->toBe([])
            ->and($this->learner->fresh()->photo_path)->toBeNull();
    });

    it('lets a class teacher look at their own learner but not change anything', function (): void {
        $membership = SchoolMembership::query()->where('user_id', $this->users['Class Teacher']->id)->sole();
        $class = ClassGroup::factory()->create(['class_teacher_membership_id' => $membership->id]);
        Enrolment::factory()->create(['learner_id' => $this->learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id]);
        $this->actingAs($this->users['Class Teacher']);

        Livewire::test(PhotoConsent::class, ['learnerId' => $this->learner->id])
            ->assertDontSee('Record consent')
            ->call('uploadPhoto')
            ->assertForbidden();
        Livewire::test(PhotoConsent::class, ['learnerId' => $this->learner->id])->set('givenBy', $this->guardian->id)->call('give', 'photo')->assertForbidden();
    });

    it('is closed to people who cannot view learners', function (): void {
        $this->actingAs($this->users['Librarian']);

        Livewire::test(PhotoConsent::class, ['learnerId' => $this->learner->id])->assertForbidden();
    });

    it('cannot reach another school\'s learner or consent', function (): void {
        $consent = givePhotoConsent($this->learner, $this->guardian->id);
        $other = Tenancy::run($this->b->id, fn () => Learner::factory()->create());

        Livewire::test(PhotoConsent::class, ['learnerId' => $other->id])->assertStatus(404);
        Livewire::test(PhotoConsent::class, ['learnerId' => $this->learner->id])->call('withdraw', 'missing')->assertStatus(404);

        expect(Tenancy::run($this->b->id, fn () => app(HasConsent::class)->handle($this->learner, ConsentPurpose::Photo)))->toBeFalse()
            ->and($consent->fresh()->withdrawn_at)->toBeNull();
    });
});
