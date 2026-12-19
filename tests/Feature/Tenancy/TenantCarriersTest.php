<?php

declare(strict_types=1);

use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\RestoreTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\TenantProbeEvent;
use Tests\Fixtures\TenantProbeListener;
use Tests\Fixtures\TenantProbeNotification;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'carrier-school']);
    TenantProbeListener::$seen = [];
    TenantProbeNotification::$seen = [];
    config(['queue.default' => 'sync']);
});

afterEach(function (): void {
    Tenancy::clear();
});

describe('queued listeners', function (): void {
    it('run as the school the event was fired for', function (): void {
        Event::listen(TenantProbeEvent::class, TenantProbeListener::class);

        Tenancy::run($this->school->id, fn () => event(new TenantProbeEvent));

        expect(TenantProbeListener::$seen)->toBe([$this->school->id])
            ->and(Tenancy::current())->toBeNull();
    });

    it('do not run for a suspended school', function (): void {
        Event::listen(TenantProbeEvent::class, TenantProbeListener::class);
        $event = Tenancy::run($this->school->id, fn () => new TenantProbeEvent);
        $this->school->suspend();

        expect(fn () => event($event))->toThrow(NoTenantContext::class)
            ->and(TenantProbeListener::$seen)->toBe([]);
    });

    it('do not run when the event carries no school', function (): void {
        Event::listen(TenantProbeEvent::class, TenantProbeListener::class);
        $event = Tenancy::run($this->school->id, fn () => new TenantProbeEvent);
        $event->tenantId = null;

        expect(fn () => event($event))->toThrow(NoTenantContext::class);
    });
});

describe('queued notifications', function (): void {
    it('are built for the school that sent them and refuse to be built without one', function (): void {
        expect(fn () => new TenantProbeNotification)->toThrow(NoTenantContext::class);

        $notification = Tenancy::run($this->school->id, fn () => new TenantProbeNotification);

        expect($notification->tenantId)->toBe($this->school->id)
            ->and($notification->middleware())->not->toBeEmpty();
    });

    it('are queued with the restoring middleware, and the queued job finds the school', function (): void {
        Queue::fake();

        Tenancy::run($this->school->id, fn () => Notification::route('mail', 'x@example.test')->notify(new TenantProbeNotification));

        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job): bool {
            $middleware = $job->middleware;

            return collect($middleware)->contains(fn ($m) => $m instanceof RestoreTenantContext)
                && $job->notification->tenantId === $this->school->id;
        });
    });
});

describe('tenant:tinker', function (): void {
    it('runs code as the chosen school', function (): void {
        $this->artisan('tenant:tinker', ['tenant' => 'carrier-school', '--execute' => 'echo App\Support\Tenancy\Tenancy::id();'])
            ->expectsOutputToContain($this->school->id)
            ->assertSuccessful();

        expect(Tenancy::current())->toBeNull();
    });

    it('accepts a school id as well as a slug', function (): void {
        $this->artisan('tenant:tinker', ['tenant' => $this->school->id, '--execute' => 'echo "ok";'])->assertSuccessful();
    });

    it('refuses an unknown school', function (): void {
        $this->artisan('tenant:tinker', ['tenant' => 'nope', '--execute' => 'echo 1;'])->assertFailed();
    });

    it('refuses a suspended school', function (): void {
        $this->school->suspend();

        $this->artisan('tenant:tinker', ['tenant' => 'carrier-school', '--execute' => 'echo 1;'])->assertFailed();
    });
});
