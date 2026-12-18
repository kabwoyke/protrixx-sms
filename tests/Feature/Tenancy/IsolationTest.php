<?php

declare(strict_types=1);

use App\Domain\Platform\Jobs\CountProbes;
use App\Domain\Platform\Models\TenancyProbe;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Platform\TenancyProbes;
use App\Support\Tenancy\Exceptions\CrossTenantAccess;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Fixtures\SetTestTenant;

beforeEach(function (): void {
    $this->tenantA = Tenant::factory()->create();
    $this->tenantB = Tenant::factory()->create();

    $this->probesA = Tenancy::run($this->tenantA->id, fn () => TenancyProbe::factory()->count(2)->create());
    $this->probesB = Tenancy::run($this->tenantB->id, fn () => TenancyProbe::factory()->count(1)->create());
});

afterEach(function (): void {
    Tenancy::clear();
});

describe('models', function (): void {
    it('shows each tenant only its own rows', function (): void {
        expect(Tenancy::run($this->tenantA->id, fn () => TenancyProbe::query()->count()))->toBe(2)
            ->and(Tenancy::run($this->tenantB->id, fn () => TenancyProbe::query()->count()))->toBe(1);
    });

    it('hides another tenant\'s row by id, however it is looked up', function (): void {
        $aId = $this->probesA->first()->id;

        Tenancy::run($this->tenantB->id, function () use ($aId): void {
            expect(TenancyProbe::query()->find($aId))->toBeNull()
                ->and(TenancyProbe::query()->whereKey($aId)->exists())->toBeFalse()
                ->and(fn () => TenancyProbe::query()->findOrFail($aId))->toThrow(ModelNotFoundException::class);
        });
    });

    it('cannot mass-update or mass-delete another tenant\'s rows', function (): void {
        Tenancy::run($this->tenantB->id, function (): void {
            TenancyProbe::query()->update(['title' => 'changed by B']);
            TenancyProbe::query()->delete();
        });

        Tenancy::run($this->tenantA->id, function (): void {
            expect(TenancyProbe::query()->count())->toBe(2)
                ->and(TenancyProbe::query()->where('title', 'changed by B')->exists())->toBeFalse();
        });
    });

    it('fails closed with no tenant: reads, writes and counts all throw', function (): void {
        Tenancy::clear();

        expect(fn () => TenancyProbe::query()->get())->toThrow(NoTenantContext::class)
            ->and(fn () => TenancyProbe::query()->count())->toThrow(NoTenantContext::class)
            ->and(fn () => TenancyProbe::query()->create(['title' => 'orphan']))->toThrow(NoTenantContext::class);
    });

    it('fills tenant_id from the current tenant on create', function (): void {
        $probe = Tenancy::run($this->tenantA->id, fn () => TenancyProbe::query()->create(['title' => 'fresh']));

        expect($probe->tenant_id)->toBe($this->tenantA->id);
    });

    it('refuses to create a row for a different tenant', function (): void {
        Tenancy::run($this->tenantA->id, function (): void {
            $probe = new TenancyProbe(['title' => 'smuggled']);
            $probe->tenant_id = $this->tenantB->id;

            expect(fn () => $probe->save())->toThrow(CrossTenantAccess::class);
        });
    });

    it('refuses to move a row to another tenant', function (): void {
        Tenancy::run($this->tenantA->id, function (): void {
            $probe = TenancyProbe::query()->firstOrFail();
            $probe->tenant_id = $this->tenantB->id;

            expect(fn () => $probe->save())->toThrow(CrossTenantAccess::class);
        });
    });

    it('allows the same title in two tenants but not twice in one', function (): void {
        Tenancy::run($this->tenantA->id, fn () => TenancyProbe::query()->create(['title' => 'Shared']));
        Tenancy::run($this->tenantB->id, fn () => TenancyProbe::query()->create(['title' => 'Shared']));

        expect(fn () => Tenancy::run($this->tenantA->id, fn () => TenancyProbe::query()->create(['title' => 'Shared'])))
            ->toThrow(QueryException::class);
    });

    it('is backed by a database foreign key as well as the application scope', function (): void {
        expect(fn () => DB::table('tenancy_probes')->insert([
            'id' => (string) Str::ulid(),
            'tenant_id' => (string) Str::ulid(),
            'title' => 'no such school',
        ]))->toThrow(QueryException::class);
    });

    it('exposes the owning tenant', function (): void {
        Tenancy::run($this->tenantA->id, function (): void {
            expect(TenancyProbe::query()->firstOrFail()->tenant->is($this->tenantA))->toBeTrue();
        });
    });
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
    })->with(['', '1', '../../etc', 'abc:def', '01HZZZZZZZZZZZZZZZZZZZZZZZ-extra']);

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
        $job = Tenancy::run($this->tenantA->id, fn () => new CountProbes);

        // The worker has no tenant, or the wrong one, when it picks the job up.
        Tenancy::set($this->tenantB->id);
        dispatch_sync($job);
        Tenancy::clear();

        expect(Cache::get("tenant:{$this->tenantA->id}:probe-count"))->toBe(2)
            ->and(Cache::get("tenant:{$this->tenantB->id}:probe-count"))->toBeNull();
    });

    it('keeps the id on the job so it survives serialisation', function (): void {
        $job = Tenancy::run($this->tenantA->id, fn () => new CountProbes);

        expect(unserialize(serialize($job))->tenantId)->toBe($this->tenantA->id);
    });

    it('fails closed when the job never captured a tenant', function (): void {
        $job = new CountProbes(captureTenant: false);

        expect(fn () => dispatch_sync($job))->toThrow(NoTenantContext::class);
    });

    it('fails closed when the tenant no longer exists', function (): void {
        $job = Tenancy::run($this->tenantB->id, fn () => new CountProbes);
        $job->tenantId = (string) Str::ulid();

        expect(fn () => dispatch_sync($job))->toThrow(NoTenantContext::class);
    });

    it('refuses to be created with no tenant to capture', function (): void {
        expect(fn () => new CountProbes)->toThrow(NoTenantContext::class);
    });
});

describe('routes', function (): void {
    beforeEach(function (): void {
        Route::get('/_test/probes/{id}', fn (string $id) => TenancyProbe::query()->findOrFail($id)->title)
            ->middleware(SetTestTenant::class);
    });

    it('serves a tenant its own row', function (): void {
        $probe = $this->probesA->first();

        $this->withHeader('X-Test-Tenant', $this->tenantA->id)->get("/_test/probes/{$probe->id}")
            ->assertOk()
            ->assertSee($probe->title);
    });

    it('answers 404, not 403, when Tenant B asks for Tenant A\'s row (no hint it exists)', function (): void {
        $probe = $this->probesA->first();

        $this->withHeader('X-Test-Tenant', $this->tenantB->id)->get("/_test/probes/{$probe->id}")
            ->assertNotFound()
            ->assertDontSee($probe->title);
    });
});

describe('livewire', function (): void {
    it('lists only the current tenant\'s rows', function (): void {
        Tenancy::set($this->tenantA->id);

        $component = Livewire::test(TenancyProbes::class);

        foreach ($this->probesA as $probe) {
            $component->assertSee($probe->title);
        }
        $component->assertDontSee($this->probesB->first()->title);
    });

    it('adds a row to the current tenant and validates the title', function (): void {
        Tenancy::set($this->tenantA->id);

        Livewire::test(TenancyProbes::class)
            ->set('title', '')->call('add')->assertHasErrors(['title' => 'required'])
            ->set('title', 'New probe')->call('add')->assertHasNoErrors()->assertSet('title', '')->assertSee('New probe');

        expect(TenancyProbe::query()->where('title', 'New probe')->value('tenant_id'))->toBe($this->tenantA->id);
    });

    it('lets Tenant B call remove with Tenant A\'s id and finds nothing to remove', function (): void {
        $aId = $this->probesA->first()->id;
        Tenancy::set($this->tenantB->id);

        Livewire::test(TenancyProbes::class)->call('remove', $aId)->assertStatus(404);

        Tenancy::run($this->tenantA->id, fn () => expect(TenancyProbe::query()->whereKey($aId)->exists())->toBeTrue());
    });

    it('does not let the browser change the locked tenant id', function (): void {
        Tenancy::set($this->tenantA->id);

        expect(fn () => Livewire::test(TenancyProbes::class)->set('tenantId', $this->tenantB->id))
            ->toThrow('Cannot update locked property');
    });

    it('rejects a component state made for one tenant when the session now belongs to another', function (): void {
        Tenancy::set($this->tenantA->id);
        $component = Livewire::test(TenancyProbes::class);

        Tenancy::set($this->tenantB->id);

        $component->call('add')->assertForbidden();
    });

    it('fails closed when mounted with no tenant', function (): void {
        // The view layer may wrap the exception, so look through the whole chain.
        $caught = null;
        try {
            Livewire::test(TenancyProbes::class);
        } catch (Throwable $e) {
            $caught = $e;
        }

        $chain = [];
        for ($e = $caught; $e !== null; $e = $e->getPrevious()) {
            $chain[] = $e::class;
        }

        expect($chain)->toContain(NoTenantContext::class);
    });
});
