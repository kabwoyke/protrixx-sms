<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\AuthenticateUser;
use App\Domain\Identity\Actions\RequestPasswordReset;
use App\Domain\Identity\Exceptions\TooManyAttempts;
use App\Domain\Identity\Services\FakeSmsGateway;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Log;

it('writes no email, phone number or password to any log while people sign in, fail, lock out and reset', function (): void {
    $lines = [];
    Log::listen(function ($event) use (&$lines): void {
        $lines[] = $event->message.' '.json_encode($event->context);
    });

    $school = Tenant::factory()->create(['slug' => 'pii-school']);
    $user = User::factory()->create(['email' => 'secret.person@example.test', 'phone' => '+254700000061', 'password' => 'Sup3r-secret-pw']);
    Tenancy::run($school->id, function () use ($user): void {
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $authenticate = app(AuthenticateUser::class);

        foreach (range(1, 6) as $i) {
            try {
                $authenticate->handle('secret.person@example.test', 'wrong-Password-1', '203.0.113.50');
            } catch (TooManyAttempts) {
            }
        }
        $authenticate->handle('0700000061', 'Sup3r-secret-pw', '203.0.113.51');

        app(RequestPasswordReset::class)->handle('0700000061');
        app(RequestPasswordReset::class)->handle('secret.person@example.test');
    });
    FakeSmsGateway::reset();

    $log = implode("\n", $lines);

    expect($log)->not->toContain('secret.person')
        ->not->toContain('254700000061')
        ->not->toContain('0700000061')
        ->not->toContain('Sup3r-secret-pw')
        ->not->toContain('wrong-Password-1');
});
