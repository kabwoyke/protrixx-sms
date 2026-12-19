<?php

declare(strict_types=1);

use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Tests\Fixtures\TenantJobProbe;

/*
 * The mechanics of tenancy itself: context, cache keys and paths, and queued jobs. What each
 * tenant-owned model, table and route does is covered for ALL of them, automatically, by
 * IsolationSuiteTest.
 */

beforeEach(function (): void {
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();

    Tenancy::run($this->tenantA->id, fn () => SchoolMembership::factory()->count(2)->create());
    Tenancy::run($this->tenantB->id, fn () => SchoolMembership::factory()->count(1)->create());
});

afterEach(function (): void {
    Tenancy::clear();
});

describe('context', function (): void {
    it('restores the previous tenant after run, even when the work throws', function (): void {
        Tenancy::set($this->tenantA->id);

        try {
            Tenancy::run($this->tenantB->id, fn () => throw new RuntimeException('boom'));
        } catch (RuntimeException) {
            // expected
        }

        expect(Tenancy::current())->toBe($this->tenantA->id);
    });

    it('clears the context after run when there was none before', function (): void {
        Tenancy::run($this->tenantA->id, fn () => null);

        expect(Tenancy::check())->toBeFalse();
    });

    it('rejects ids that are not ULIDs (they end up in cache keys and paths)', function (string $bad): void {
        expect(fn () => Tenancy::set($bad))->toThrow(InvalidArgumentException::class);
    })->with(['', '1', '../../etc', 'abc:def', '01HZZZZZZZZZZZZZZZZZZZZZZ-extra']);

    it('prefixes cache keys and storage paths with the tenant and blocks traversal', function (): void {
        Tenancy::set($this->tenantA->id);

        expect(Tenancy::cacheKey('x'))->toBe("tenant:{$this->tenantA->id}:x")
            ->and(Tenancy::path('photos/a.jpg'))->toBe("tenants/{$this->tenantA->id}/photos/a.jpg")
            ->and(Tenancy::path('/photos//a.jpg'))->toBe("tenants/{$this->tenantA->id}/photos/a.jpg")
            ->and(fn () => Tenancy::path('../tenants/other/secret'))->toThrow(InvalidArgumentException::class);
    });

    it('refuses cache keys and paths with no tenant', function (): void {
        expect(fn () => Tenancy::cacheKey('x'))->toThrow(NoTenantContext::class)
            ->and(fn () => Tenancy::path('x'))->toThrow(NoTenantContext::class);
    });

    it('shares the tenant id with log records through Context', function (): void {
        Tenancy::set($this->tenantA->id);

        expect(Context::get('tenant_id'))->toBe($this->tenantA->id);
    });
});

describe('jobs', function (): void {
    it('restores the tenant that dispatched the job, not whoever is current when it runs', function (): void {
        $job = Tenancy::run($this->tenantA->id, fn () => new TenantJobProbe);

        // The worker has no tenant, or the wrong one, when it picks the job up.
        Tenancy::set($this->tenantB->id);
        dispatch_sync($job);
        Tenancy::clear();

        expect(Cache::get("tenant:{$this->tenantA->id}:membership-count"))->toBe(2)
            ->and(Cache::get("tenant:{$this->tenantB->id}:membership-count"))->toBeNull();
    });

    it('keeps the id on the job so it survives serialisation', function (): void {
        $job = Tenancy::run($this->tenantA->id, fn () => new TenantJobProbe);

        expect(unserialize(serialize($job))->tenantId)->toBe($this->tenantA->id);
    });

    it('fails closed when the job never captured a tenant', function (): void {
        expect(fn () => dispatch_sync(new TenantJobProbe(captureTenant: false)))->toThrow(NoTenantContext::class);
    });

    it('fails closed when the tenant no longer exists', function (): void {
        $job = Tenancy::run($this->tenantB->id, fn () => new TenantJobProbe);
        $job->tenantId = (string) Str::ulid();

        expect(fn () => dispatch_sync($job))->toThrow(NoTenantContext::class);
    });

    it('refuses to be created with no tenant to capture', function (): void {
        expect(fn () => new TenantJobProbe)->toThrow(NoTenantContext::class);
    });
});
