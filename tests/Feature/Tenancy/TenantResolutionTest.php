<?php

declare(strict_types=1);

use App\Domain\Platform\Models\Campus;
use App\Domain\Platform\Models\Tenant;
use App\Http\Middleware\ResolveTenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->schoolA = Tenant::factory()->create(['slug' => 'school-a', 'name' => 'School A']);
    $this->schoolB = Tenant::factory()->create(['slug' => 'school-b', 'name' => 'School B']);

    $this->campusA = Tenancy::run($this->schoolA->id, fn () => Campus::factory()->create(['name' => 'A Main']));
    $this->campusB = Tenancy::run($this->schoolB->id, fn () => Campus::factory()->create(['name' => 'B Main']));

    // Uses implicit route-model binding on a tenant-scoped model: this only works if the school
    // is already known when binding runs.
    Route::middleware('web')->domain('{school}.localhost')->get('/_test/campuses/{campus}', fn (Campus $campus) => $campus->name);
    Route::middleware('web')->domain('{school}.localhost')->get('/_test/whoami', fn () => Tenancy::id());
});

afterEach(function (): void {
    Tenancy::clear();
});

describe('which school a request is for', function (): void {
    it('serves the marketing page on the central domain with no school', function (): void {
        $this->get('http://localhost/')->assertOk()->assertDontSee('School A');
    });

    it('serves a school on its own subdomain', function (): void {
        $this->get('http://school-a.localhost/login')->assertOk()->assertSee('School A');
        $this->get('http://school-b.localhost/login')->assertOk()->assertSee('School B');
    });

    it('sets the tenant for the handler, from the host', function (): void {
        $this->get('http://school-a.localhost/_test/whoami')->assertOk()->assertSee($this->schoolA->id);
        $this->get('http://school-b.localhost/_test/whoami')->assertOk()->assertSee($this->schoolB->id);
    });

    it('does not leave a tenant set after the request', function (): void {
        $this->get('http://school-a.localhost/login')->assertOk();

        expect(Tenancy::current())->toBeNull();
    });

    it('returns 404 for an unknown school', function (): void {
        $this->get('http://nobody.localhost/')->assertNotFound();
    });

    it('returns 404 for a reserved name, a nested subdomain and an invalid label', function (string $host): void {
        $this->get("http://{$host}/")->assertNotFound();
    })->with(['www.localhost', 'api.localhost', 'a.b.localhost', 'under_score.localhost', '-bad.localhost']);

    it('does not treat a lookalike host as a school', function (): void {
        // evil.com is not under the central domain: no tenant, and the school route does not match.
        $this->get('http://school-a.localhost.evil.com/')->assertNotFound();
    });

    it('shows a clear page for a suspended school and never sets its tenant', function (): void {
        $this->schoolA->suspend();

        $this->get('http://school-a.localhost/')->assertForbidden()->assertSee('School A');
        expect(Tenancy::current())->toBeNull();

        $this->schoolA->reactivate();
        $this->get('http://school-a.localhost/login')->assertOk();
    });
});

describe('route-model binding', function (): void {
    it('binds a tenant-scoped model for the current school', function (): void {
        $this->get("http://school-a.localhost/_test/campuses/{$this->campusA->id}")->assertOk()->assertSee('A Main');
    });

    it('cannot bind another school\'s model, in either direction', function (): void {
        $this->get("http://school-b.localhost/_test/campuses/{$this->campusA->id}")->assertNotFound();
        $this->get("http://school-a.localhost/_test/campuses/{$this->campusB->id}")->assertNotFound();
    });

    it('runs the tenant resolver before authentication, on web and API routes', function (): void {
        Route::middleware('api')->get('/api/_order', fn () => 'x')->middleware('auth:sanctum')->name('order.api');
        Route::middleware('web')->get('/_order', fn () => 'x')->middleware('auth')->name('order.web');

        Route::getRoutes()->refreshNameLookups();

        foreach (['order.api', 'order.web'] as $name) {
            $middleware = app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName($name));
            $resolver = array_search(ResolveTenant::class, $middleware, true);
            $auth = collect($middleware)->search(fn ($m) => is_string($m) && str_starts_with($m, 'Illuminate\\Auth\\Middleware\\Authenticate'));

            expect($resolver)->toBeInt()->and($auth)->toBeInt()->and($resolver)->toBeLessThan($auth);
        }
    });

    it('runs the tenant resolver before route-model binding', function (): void {
        $route = Route::getRoutes()->getByName('tenant.home');
        $middleware = app('router')->gatherRouteMiddleware($route);

        $resolver = array_search(ResolveTenant::class, $middleware, true);
        $binding = array_search(SubstituteBindings::class, $middleware, true);

        expect($resolver)->toBeInt()->and($binding)->toBeInt()->and($resolver)->toBeLessThan($binding);
    });

    it('also covers Livewire\'s shared update endpoint, so components work on a school host', function (): void {
        $route = collect(Route::getRoutes()->getRoutes())->first(fn ($route) => str_ends_with($route->uri(), '/update') && str_contains($route->uri(), 'livewire'));

        expect(app('router')->gatherRouteMiddleware($route))->toContain(ResolveTenant::class);
    });
});

describe('the school record', function (): void {
    it('rejects an invalid or reserved slug when saving', function (string $slug): void {
        expect(fn () => Tenant::factory()->create(['slug' => $slug]))->toThrow(InvalidArgumentException::class);
    })->with(['Upper', 'a', 'has space', 'two--hyphens', '-lead', 'trail-', 'admin', 'www', 'x.y']);

    it('suspends and reactivates', function (): void {
        $this->schoolA->suspend();
        expect($this->schoolA->fresh()->isActive())->toBeFalse()->and($this->schoolA->fresh()->suspended_at)->not->toBeNull();

        $this->schoolA->reactivate();
        expect($this->schoolA->fresh()->isActive())->toBeTrue()->and($this->schoolA->fresh()->suspended_at)->toBeNull();
    });

    it('builds its host from the central domain', function (): void {
        expect($this->schoolA->host())->toBe('school-a.localhost');
    });

    it('lets two schools use the same campus name but not one school twice', function (): void {
        Tenancy::run($this->schoolB->id, fn () => Campus::factory()->create(['name' => 'A Main']));

        expect(fn () => Tenancy::run($this->schoolA->id, fn () => Campus::factory()->create(['name' => 'A Main'])))
            ->toThrow(QueryException::class);
    });
});
