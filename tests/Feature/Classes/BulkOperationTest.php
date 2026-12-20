<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\BulkOperations\Actions\StartBulkOperation;
use App\Domain\BulkOperations\BulkOperationType;
use App\Domain\BulkOperations\Jobs\RunBulkOperation;
use App\Domain\BulkOperations\Models\BulkOperation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create();
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);

    $this->registrar = User::factory()->create();
    $this->membership = SchoolMembership::factory()->create(['user_id' => $this->registrar->id]);
    $this->registrar->assignRole('Registrar');
    $this->actingAs($this->registrar);

    $this->input = [
        'from' => AcademicYear::factory()->create(['year' => 2031])->id,
        'to' => AcademicYear::factory()->create(['year' => 2032])->id,
        'effective_on' => '2031-11-28',
        'exceptions' => [],
    ];
});

afterEach(fn () => Tenancy::clear());

function startRollover(array $input): BulkOperation
{
    return app(StartBulkOperation::class)->handle(BulkOperationType::Rollover, $input);
}

it('queues the work for this school and allows only one unfinished run of a kind', function (): void {
    Queue::fake();

    $operation = startRollover($this->input);

    Queue::assertPushed(RunBulkOperation::class, fn (RunBulkOperation $job): bool => $job->tenantId === $this->school->id && $job->operationId === $operation->id);
    expect($operation->fresh()->status)->toBe('queued')
        ->and(fn () => startRollover($this->input))->toThrow(ValidationException::class);

    $this->travel(StartBulkOperation::STALE_MINUTES + 1)->minutes();
    startRollover($this->input);
    expect($operation->fresh()->status)->toBe('failed');
});

it('runs as the person who asked, and leaves the signed-in user as it was', function (): void {
    Queue::fake();
    $operation = startRollover($this->input);
    Auth::forgetUser();

    (new RunBulkOperation($operation->id))->handle();

    expect($operation->fresh()->status)->toBe('done')
        ->and($operation->fresh()->result)->toEqual(['promoted' => 0, 'repeated' => 0, 'graduated' => 0, 'skipped' => 0])
        ->and(Auth::user())->toBeNull();
});

it('does nothing for someone who has since lost the ability or left the school', function (Closure $lose): void {
    Queue::fake();
    $operation = startRollover($this->input);
    $lose($this);

    (new RunBulkOperation($operation->id))->handle();

    expect($operation->fresh()->status)->toBe('failed')->and($operation->fresh()->result)->toBeNull();
})->with([
    'role removed' => [fn ($test) => $test->registrar->syncRoles([])],
    'membership suspended' => [fn ($test) => $test->membership->forceFill(['status' => 'suspended'])->save()],
]);

it('refuses to queue for someone without the ability', function (): void {
    $this->registrar->syncRoles([]);

    expect(fn () => startRollover($this->input))->toThrow(AuthorizationException::class)
        ->and(BulkOperation::query()->count())->toBe(0);
});
