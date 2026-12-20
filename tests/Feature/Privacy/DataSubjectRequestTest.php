<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\LearnerStatusHistory;
use App\Domain\Consent\Actions\GiveConsent;
use App\Domain\Consent\Actions\HasConsent;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Imports\Actions\ExportLearners;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Learners\Models\LearnerMedicalNote;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Privacy\Actions\EraseLearner;
use App\Domain\Privacy\Actions\ExportLearnerData;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Livewire\Tenant\Privacy\Index;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    Storage::fake('local');
    $this->a = Tenant::factory()->create(['slug' => 'dsr-a']);
    $this->b = Tenant::factory()->create(['slug' => 'dsr-b']);
    (new ProvisionSchoolRoles)->handle($this->a);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'dsr-a']);
    $this->users = [];
    foreach (['Principal', 'Registrar'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }
    $this->actingAs($this->users['Principal']);

    $this->learner = Learner::factory()->create(['admission_no' => 'D-1', 'first_name' => 'Zuri', 'date_of_birth' => now()->subYears(9)->toDateString()]);
    $this->sibling = Learner::factory()->create();
    $this->own = Guardian::factory()->create(['name' => 'Only Parent']);
    $this->shared = Guardian::factory()->create(['name' => 'Shared Parent']);
    LearnerGuardian::factory()->create(['learner_id' => $this->learner->id, 'guardian_id' => $this->own->id]);
    LearnerGuardian::factory()->create(['learner_id' => $this->learner->id, 'guardian_id' => $this->shared->id]);
    LearnerGuardian::factory()->create(['learner_id' => $this->sibling->id, 'guardian_id' => $this->shared->id]);
    app(GiveConsent::class)->handle($this->learner, ConsentPurpose::Photo, $this->own->id, '2026-12-01');
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

function dataRequest(Learner $learner, RequestType $type): DataSubjectRequest
{
    return DataSubjectRequest::factory()->create(['learner_id' => $learner->id, 'type' => $type, 'requested_by' => 'Mother']);
}

it('logs a request against an admission number of this school only', function (): void {
    Tenancy::run($this->b->id, fn () => Learner::factory()->create(['admission_no' => 'OTHER-9']));

    Livewire::test(Index::class)->set('admissionNo', 'OTHER-9')->set('requestedBy', 'Mother')->call('open')->assertHasErrors('admission_no')
        ->set('admissionNo', 'D-1')->call('open')->assertHasNoErrors()->assertSee('Zuri');

    expect(DataSubjectRequest::query()->sole()->requested_by)->toBe('Mother')
        ->and(AuditLog::query()->where('action', 'data_subject_request.created')->sole()->after)->not->toHaveKey('requested_by');
});

it('gives a full copy of the learner\'s data, medical note included, and records it', function (): void {
    LearnerMedicalNote::query()->create(['learner_id' => $this->learner->id, 'alerts' => 'Asthma']);

    $data = app(ExportLearnerData::class)->handle($this->learner);

    expect($data['learner']['admission_no'])->toBe('D-1')
        ->and($data['medical_alerts'])->toBe('Asthma')
        ->and(array_column($data['guardians'], 'name'))->toContain('Only Parent', 'Shared Parent')
        ->and($data['consents'])->toHaveCount(1)
        ->and(AuditLog::query()->where('action', 'learner.data_exported')->count())->toBe(1);

    Livewire::test(Index::class)->call('export', dataRequest($this->learner, RequestType::Export)->id)->assertFileDownloaded('learner-data-D-1.json');
});

it('stops consented uses and the register export while processing is restricted', function (): void {
    $request = dataRequest($this->learner, RequestType::Restrict);

    Livewire::test(Index::class)->call('restrict', $request->id, true);

    expect(app(HasConsent::class)->handle($this->learner, ConsentPurpose::Photo))->toBeFalse()
        ->and(array_column(app(ExportLearners::class)->handle('full'), 0))->not->toContain('D-1');

    Livewire::test(Index::class)->call('restrict', $request->id, false);
    expect(app(HasConsent::class)->handle($this->learner, ConsentPurpose::Photo))->toBeTrue();
});

describe('erasure', function (): void {
    beforeEach(function (): void {
        $class = ClassGroup::factory()->create();
        Enrolment::factory()->create(['learner_id' => $this->learner->id, 'class_group_id' => $class->id, 'academic_year_id' => $class->academic_year_id]);
        LearnerStatusHistory::factory()->create(['learner_id' => $this->learner->id]);
        LearnerMedicalNote::query()->create(['learner_id' => $this->learner->id, 'alerts' => 'Asthma']);
        $this->document = LearnerDocument::factory()->create(['learner_id' => $this->learner->id, 'path' => 'tenants/x/birth.pdf']);
        Storage::disk('local')->put($this->document->path, 'file');
        $this->request = dataRequest($this->learner, RequestType::Erase);
    });

    it('needs the admission number typed back', function (): void {
        Livewire::test(Index::class)->set('confirmation', 'D-2')->call('erase', $this->request->id)->assertHasErrors('confirmation');

        expect(Learner::query()->whereKey($this->learner->id)->exists())->toBeTrue();
        Storage::disk('local')->assertExists($this->document->path);
    });

    it('removes the learner, their records, files and unshared guardians, and nothing else', function (): void {
        Livewire::test(Index::class)->set('confirmation', 'D-1')->call('erase', $this->request->id)->assertHasNoErrors()->assertSee('erased learner')->assertDontSee('Zuri');

        expect(Learner::withTrashed()->whereKey($this->learner->id)->exists())->toBeFalse()
            ->and(LearnerStatusHistory::query()->count())->toBe(0)
            ->and(LearnerMedicalNote::query()->count())->toBe(0)
            ->and(Consent::query()->count())->toBe(0)
            ->and(Enrolment::query()->count())->toBe(0)
            ->and(Guardian::withTrashed()->pluck('name')->all())->toBe(['Shared Parent'])
            ->and(Learner::query()->whereKey($this->sibling->id)->exists())->toBeTrue()
            ->and($this->request->fresh()->status)->toBe('completed')
            ->and($this->request->fresh()->requested_by)->toBeNull()
            ->and(AuditLog::query()->where('action', 'learner.erased')->count())->toBe(1);
        Storage::disk('local')->assertMissing($this->document->path);

        $trail = json_encode(AuditLog::query()->get(['before', 'after'])->toArray());
        expect($trail)->not->toContain('Only Parent')->not->toContain('Zuri');

        // History stays append-only for everyone else once the erasure is over.
        $other = LearnerStatusHistory::factory()->create(['learner_id' => $this->sibling->id]);
        expect(fn () => $other->delete())->toThrow(QueryException::class);
    });

    it('is refused to support sessions, to the wrong request type and a second time', function (): void {
        $wrong = dataRequest($this->learner, RequestType::Export);
        expect(fn () => app(EraseLearner::class)->handle($wrong, 'D-1'))->toThrow(HttpException::class);

        Context::add('impersonator_id', 'support');
        expect(fn () => app(EraseLearner::class)->handle($this->request, 'D-1'))->toThrow(HttpException::class)
            ->and(fn () => app(ExportLearnerData::class)->handle($this->learner))->toThrow(HttpException::class);
        Context::forget('impersonator_id');

        app(EraseLearner::class)->handle($this->request, 'D-1');
        expect(fn () => app(EraseLearner::class)->handle($this->request, 'D-1'))->toThrow(ValidationException::class);
    });
});

it('is closed without the ability, and cannot reach another school\'s request', function (): void {
    $foreign = Tenancy::run($this->b->id, fn () => DataSubjectRequest::factory()->create());

    Livewire::test(Index::class)->call('export', $foreign->id)->assertStatus(404);
    Livewire::actingAs($this->users['Registrar'])->test(Index::class)->assertForbidden();
});
