<?php

declare(strict_types=1);

use App\Domain\Platform\Models\PlatformAdmin;
use App\Support\Tenancy\CrossTenant;
use Illuminate\Support\Facades\Hash;

it('creates an admin who has no two-step verification yet and records it', function (): void {
    $this->artisan('platform:create-admin', ['email' => 'New.Admin@Protrixx.test', 'name' => 'New Admin', '--password' => 'long-enough-pass-1'])->assertSuccessful();

    $admin = PlatformAdmin::query()->where('email', 'new.admin@protrixx.test')->firstOrFail();
    expect(Hash::check('long-enough-pass-1', $admin->password))->toBeTrue()->and($admin->hasTwoFactor())->toBeFalse()
        ->and(CrossTenant::auditLogs()->where('action', 'platform.admin_created')->count())->toBe(1);
});

it('refuses weak passwords, bad emails and duplicates', function (string $email, string $password): void {
    PlatformAdmin::factory()->create(['email' => 'taken@protrixx.test']);

    $this->artisan('platform:create-admin', ['email' => $email, 'name' => 'Someone', '--password' => $password])->assertFailed();

    expect(PlatformAdmin::query()->count())->toBe(1);
})->with([
    'short password' => ['ok@protrixx.test', 'short1'],
    'no number' => ['ok@protrixx.test', 'only-letters-here'],
    'bad email' => ['not-an-email', 'long-enough-pass-1'],
    'duplicate' => ['TAKEN@protrixx.test', 'long-enough-pass-1'],
]);
