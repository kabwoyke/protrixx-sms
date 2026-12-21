<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Access\Models\Role;
use App\Domain\Admissions\Models\AdmissionApplication;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Exam;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Identity\Models\PersonalAccessToken;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Learners\Models\AdmissionCounter;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerDocument;
use App\Domain\Learners\Models\LearnerMedicalNote;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\School\Models\Term;
use App\Domain\Timetable\Models\Room;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use App\Support\Tenancy\Exceptions\CrossTenantAccess;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Spatie\LaravelPdf\Facades\Pdf;

/*
 * THE ISOLATION SUITE. It discovers every tenant-owned model, table and route, so a new one
 * cannot slip in untested: it is covered automatically, or this suite fails and says what is
 * missing. Nothing here is written per model or per route.
 */

/**
 * Models whose rows belong to a school but that no factory builds. Each makes one row for the
 * school that is current.
 *
 * @return array<class-string<Model>, Closure(): Model>
 */
function isolationBuilders(): array
{
    return [
        Role::class => fn (): Model => Role::query()->create(['name' => 'Isolation role '.uniqid(), 'guard_name' => 'web']),
        AdmissionCounter::class => fn (): Model => AdmissionCounter::query()->create(['scope' => 'isolation', 'last_number' => 1]),
        LearnerMedicalNote::class => fn (): Model => LearnerMedicalNote::query()->create(['learner_id' => Learner::factory()->create()->id, 'alerts' => 'isolation']),
        PersonalAccessToken::class => function (): Model {
            $user = User::factory()->create();
            SchoolMembership::factory()->create(['user_id' => $user->id]);

            return $user->createToken('isolation')->accessToken;
        },
    ];
}

/**
 * Pivot tables that carry tenant_id but have no model: reachable only through a tenant-scoped
 * Role or user, and guarded by composite foreign keys (see RbacTest).
 */
const ISOLATION_PIVOT_TABLES = [
    'model_has_roles' => 'Assignment of a role to a person; composite FK (tenant_id, role_id) proven in RbacTest.',
    'model_has_permissions' => 'Direct permissions are not used; the table exists for the package and is tenant-keyed.',
];

/**
 * @return list<class-string<Model>>
 */
function tenantOwnedModels(): array
{
    return array_values(array_filter(appModels(), fn (string $class): bool => in_array(BelongsToTenant::class, class_uses_recursive($class), true)));
}

function buildRowFor(string $class): Model
{
    $builders = isolationBuilders();

    if (isset($builders[$class])) {
        return $builders[$class]();
    }

    if (method_exists($class, 'factory')) {
        /** @var Model */
        return $class::factory()->create();
    }

    throw new LogicException("{$class} is tenant-owned but has neither a factory nor an entry in isolationBuilders(): add one so the isolation suite can cover it.");
}

describe('every tenant-owned model', function (): void {
    beforeEach(function (): void {
        $this->a = Tenant::factory()->create();
        $this->b = Tenant::factory()->create();
    });

    afterEach(fn () => Tenancy::clear());

    it('is found, so this suite cannot silently check nothing', function (): void {
        expect(tenantOwnedModels())->toContain(SchoolMembership::class, Role::class, PersonalAccessToken::class)->and(count(tenantOwnedModels()))->toBeGreaterThanOrEqual(8);
    });

    it('is invisible to another school, however it is looked up, and is fenced on write', function (): void {
        $problems = [];

        foreach (tenantOwnedModels() as $class) {
            try {
                $row = Tenancy::run($this->a->id, fn () => buildRowFor($class));
                $id = $row->getKey();
                $table = $row->getTable();

                if ($row->getAttribute('tenant_id') !== $this->a->id) {
                    $problems[] = "{$class}: tenant_id was not filled from the current school";
                }

                Tenancy::run($this->b->id, function () use ($class, $id, &$problems): void {
                    if ($class::query()->count() !== 0) {
                        $problems[] = "{$class}: another school's rows are counted";
                    }
                    if ($class::query()->find($id) !== null || $class::query()->whereKey($id)->exists()) {
                        $problems[] = "{$class}: another school's row is found by id";
                    }
                    $class::query()->update(['tenant_id' => $this->b->id]);
                    $class::query()->delete();
                });

                $stillThere = Tenancy::run($this->a->id, fn () => $class::query()->whereKey($id)->where('tenant_id', $this->a->id)->exists());
                if (! $stillThere) {
                    $problems[] = "{$class}: another school could change or delete the row ({$table})";
                }

                try {
                    $class::query()->count();
                    $problems[] = "{$class}: a read with no school did not fail closed";
                } catch (NoTenantContext) {
                    // expected
                }

                Tenancy::run($this->a->id, function () use ($row, &$problems, $class): void {
                    $moved = $row->fresh();
                    $moved?->setAttribute('tenant_id', $this->b->id);
                    try {
                        $moved?->save();
                        $problems[] = "{$class}: a row could be moved to another school";
                    } catch (CrossTenantAccess) {
                        // expected
                    }

                    $foreign = new $class;
                    $foreign->setAttribute('tenant_id', $this->b->id);
                    try {
                        $foreign->save();
                        $problems[] = "{$class}: a row could be created for another school";
                    } catch (CrossTenantAccess) {
                        // expected
                    }
                });
            } catch (Throwable $e) {
                $problems[] = "{$class}: ".$e::class.': '.$e->getMessage();
            }
        }

        expect($problems)->toBe([]);
    });

    it('covers the nullable-tenant audit trail too: scoped reads, nothing leaks across schools', function (): void {
        Tenancy::run($this->a->id, fn () => app(RecordAudit::class)->handle('isolation.check'));

        expect(Tenancy::run($this->b->id, fn () => AuditLog::query()->count()))->toBe(0)
            ->and(Tenancy::run($this->a->id, fn () => AuditLog::query()->where('action', 'isolation.check')->count()))->toBe(1)
            ->and((new AuditLog)->hasGlobalScope(TenantScope::class))->toBeTrue();
        expect(fn () => AuditLog::query()->count())->toThrow(NoTenantContext::class);
    });
});

describe('every table with a tenant_id', function (): void {
    it('is owned by a tenant-scoped model, or is a documented pivot, or is the audit trail', function (): void {
        $covered = array_map(fn (string $class): string => (new $class)->getTable(), tenantOwnedModels());
        $covered[] = (new AuditLog)->getTable();
        $unowned = [];

        foreach (Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false) as $table) {
            if (Schema::hasColumn($table, 'tenant_id') && ! in_array($table, $covered, true) && ! array_key_exists($table, ISOLATION_PIVOT_TABLES)) {
                $unowned[] = $table;
            }
        }

        expect($unowned)->toBe([], 'These tables carry tenant_id but no tenant-scoped model covers them in the isolation suite.');
    });

    it('keeps the pivot allowlist free of stale entries', function (): void {
        $tables = Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false);

        expect(array_values(array_diff(array_keys(ISOLATION_PIVOT_TABLES), $tables)))->toBe([]);
    });
});

describe('every route', function (): void {
    beforeEach(function (): void {
        $this->a = Tenant::factory()->create(['slug' => 'iso-a', 'name' => 'Isolation School Alpha']);
        $this->b = Tenant::factory()->create(['slug' => 'iso-b', 'name' => 'Isolation School Beta']);
        (new ProvisionSchoolRoles)->handle($this->a);
        (new ProvisionSchoolRoles)->handle($this->b);

        $this->principalA = User::factory()->create();
        $this->parentA = User::factory()->create();
        $this->principalB = User::factory()->create();
        Tenancy::run($this->a->id, function (): void {
            foreach ([[$this->principalA, 'Principal'], [$this->parentA, 'Parent / Guardian']] as [$user, $role]) {
                SchoolMembership::factory()->create(['user_id' => $user->id]);
                $user->assignRole($role);
            }
            $this->roleA = Role::query()->where('template_key', 'bursar')->firstOrFail()->id;

            Storage::fake('local');
            Pdf::fake();
            $learner = Learner::factory()->create();
            $document = LearnerDocument::factory()->create(['learner_id' => $learner->id, 'path' => 'tenants/iso/isolation.pdf']);
            Storage::disk('local')->put($document->path, 'isolation');
            $this->recordIds = ['learner' => $learner->id, 'document' => $document->id, 'classGroup' => ClassGroup::factory()->create()->id, 'application' => AdmissionApplication::factory()->create()->id, 'membership' => SchoolMembership::query()->where('user_id', $this->parentA->id)->sole()->id, 'type' => 'csv', 'batch' => ImportBatch::factory()->create()->id, 'term' => Term::factory()->create()->id, 'room' => Room::factory()->create()->id, 'assessment' => Assessment::factory()->create()->id, 'exam' => Exam::factory()->create()->id, 'level' => Level::factory()->create()->id, 'reportRun' => ReportRun::factory()->create()->id, 'report' => Report::factory()->create()->id];
        });
        Tenancy::run($this->b->id, function (): void {
            SchoolMembership::factory()->create(['user_id' => $this->principalB->id]);
            $this->principalB->assignRole('Principal');
        });
        Tenancy::clear();
    });

    afterEach(fn () => Tenancy::clear());

    /** @return list<LaravelRoute> */
    $routes = fn (string $kind): array => array_values(array_filter(Route::getRoutes()->getRoutes(), fn (LaravelRoute $r): bool => isolationKind($r) === $kind));

    it('is classified: nothing new can exist without this suite deciding how to test it', function (): void {
        $unclassified = collect(Route::getRoutes()->getRoutes())->filter(fn (LaravelRoute $r): bool => isolationKind($r) === 'unclassified')->map(fn (LaravelRoute $r): string => implode('|', $r->methods()).' '.$r->uri())->values()->all();

        expect($unclassified)->toBe([]);
    });

    it('finds the school routes it is meant to check', function () use ($routes): void {
        expect(count($routes('tenant')))->toBeGreaterThanOrEqual(15);
    });

    it('never serves a school route to a guest, apart from the reviewed public ones', function () use ($routes): void {
        $problems = [];

        foreach ($routes('tenant') as $route) {
            $response = isolationCall($this, $route, 'iso-a', $this->roleA);
            $status = $response->getStatusCode();
            $public = in_array($route->getName(), ISOLATION_PUBLIC_SCHOOL_ROUTES, true);

            if ($status >= 500) {
                $problems[] = "{$route->uri()}: server error {$status} for a guest";
            } elseif (! $public && ! in_array($status, [302, 401, 403, 404, 405], true)) {
                $problems[] = "{$route->uri()}: answered {$status} to a guest";
            } elseif (! $public && $status === 302 && ! str_contains((string) $response->headers->get('Location'), '/login')) {
                $problems[] = "{$route->uri()}: guest redirected to ".$response->headers->get('Location');
            }
        }

        expect($problems)->toBe([]);
    });

    it('turns away a member of school B on every school A route, and shows nothing of A', function () use ($routes): void {
        $problems = [];

        foreach ($routes('tenant') as $route) {
            if (in_array($route->getName(), ISOLATION_PUBLIC_SCHOOL_ROUTES, true)) {
                continue;
            }

            Auth::forgetGuards();
            $this->actingAs($this->principalB);
            $response = isolationCall($this, $route, 'iso-a', $this->roleA);

            if ($response->getStatusCode() !== 403) {
                $problems[] = "{$route->uri()}: answered {$response->getStatusCode()} to a member of another school";
            }
            if (str_contains((string) $response->getContent(), 'Isolation School Alpha')) {
                $problems[] = "{$route->uri()}: leaked school A's name to school B's member";
            }
        }

        expect($problems)->toBe([]);
    });

    it('gives school B no way to reach school A\'s records by id, even as its own principal', function () use ($routes): void {
        $problems = [];

        foreach ($routes('tenant') as $route) {
            // {type} is a file format (csv or xlsx), not a record.
            if (array_diff($route->parameterNames(), ['school', 'type']) === [] || in_array($route->getName(), ISOLATION_PUBLIC_SCHOOL_ROUTES, true)) {
                continue;
            }

            Auth::forgetGuards();
            $this->actingAs($this->principalB);
            $response = isolationCall($this, $route, 'iso-b', $this->roleA);

            if (! in_array($response->getStatusCode(), [403, 404], true)) {
                $problems[] = "{$route->uri()}: answered {$response->getStatusCode()} for another school's id";
            }
        }

        expect($problems)->toBe([]);
    });

    it('enforces the ability: a person with no abilities is refused every route that asks for one, and the principal is not', function () use ($routes): void {
        $problems = [];

        foreach ($routes('tenant') as $route) {
            $needsAbility = collect($route->gatherMiddleware())->contains(fn (mixed $m): bool => is_string($m) && str_starts_with($m, 'permission:'));

            if (! $needsAbility) {
                continue;
            }

            Auth::forgetGuards();
            $this->actingAs($this->parentA);
            $denied = isolationCall($this, $route, 'iso-a', $this->roleA)->getStatusCode();

            Auth::forgetGuards();
            $this->actingAs($this->principalA);
            $allowed = isolationCall($this, $route, 'iso-a', $this->roleA)->getStatusCode();

            if ($denied !== 403) {
                $problems[] = "{$route->uri()}: a person with no abilities got {$denied}";
            }
            if ($allowed === 403 || $allowed >= 500) {
                $problems[] = "{$route->uri()}: the principal got {$allowed}";
            }
        }

        expect($problems)->toBe([]);
    });

    it('never gives a server error to the principal on any school route', function () use ($routes): void {
        $problems = [];

        foreach ($routes('tenant') as $route) {
            Auth::forgetGuards();
            $this->actingAs($this->principalA);
            $status = isolationCall($this, $route, 'iso-a', $this->roleA)->getStatusCode();

            if ($status >= 500) {
                $problems[] = "{$route->uri()}: {$status}";
            }
        }

        expect($problems)->toBe([]);
    });

    it('closes the console to guests and to school users', function () use ($routes): void {
        $problems = [];

        foreach ($routes('console') as $route) {
            if (in_array($route->getName(), ['console.login', 'console.two-factor'], true)) {
                continue;
            }

            foreach ([null, $this->principalA] as $who) {
                Auth::forgetGuards();
                $who === null ? null : $this->actingAs($who);
                $response = isolationCall($this, $route, null, $this->roleA);

                if (! ($response->isRedirect() && str_contains((string) $response->headers->get('Location'), '/console/login'))) {
                    $problems[] = "{$route->uri()}: answered {$response->getStatusCode()} to ".($who === null ? 'a guest' : 'a school user');
                }
            }
        }

        expect($problems)->toBe([]);
    });

    it('rejects every protected API call without a token, and a token from another school', function () use ($routes): void {
        $problems = [];
        $token = Tenancy::run($this->a->id, fn () => $this->principalA->createToken('iso')->plainTextToken);

        foreach ($routes('api') as $route) {
            $protected = collect($route->gatherMiddleware())->contains(fn (mixed $m): bool => is_string($m) && str_starts_with($m, 'auth:'));

            if (! $protected) {
                continue;
            }

            Auth::forgetGuards();
            $anonymous = isolationCall($this, $route, 'iso-a', $this->roleA)->getStatusCode();
            Auth::forgetGuards();
            $foreign = isolationCall($this, $route, 'iso-b', $this->roleA, ['Authorization' => "Bearer {$token}"])->getStatusCode();

            if ($anonymous !== 401) {
                $problems[] = "{$route->uri()}: {$anonymous} without a token";
            }
            if ($foreign !== 401) {
                $problems[] = "{$route->uri()}: school A's token gave {$foreign} on school B";
            }
        }

        expect($problems)->toBe([]);
    });
});

/** School routes that are public on purpose. Reviewed in PublicRoutesTest. */
const ISOLATION_PUBLIC_SCHOOL_ROUTES = ['login', 'password.request', 'password.reset', 'impersonation.consume'];

function isolationKind(LaravelRoute $route): string
{
    $uri = $route->uri();
    $name = (string) $route->getName();

    return match (true) {
        str_starts_with($uri, 'livewire') || $uri === 'up' || str_starts_with($uri, '_') || str_starts_with($uri, 'storage/') || str_starts_with($uri, 'docs/') || $name === 'storage.local' => 'framework',
        $route->getDomain() !== null && str_starts_with($route->getDomain(), '{school}.') => 'tenant',
        str_starts_with($name, 'console.') => 'console',
        str_starts_with($uri, 'api/') => 'api',
        in_array($name, ['home', 'locale.update'], true) => 'central',
        default => 'unclassified',
    };
}

/**
 * Calls a route with plausible values for its parameters. A parameter it does not know makes the
 * suite fail loudly rather than skip the route.
 *
 * @param  array<string, string>  $headers
 */
function isolationCall(object $test, LaravelRoute $route, ?string $slug, string $roleId, array $headers = []): TestResponse
{
    $uri = $route->uri();
    foreach ($route->parameterNames() as $parameter) {
        $value = match ($parameter) {
            'role' => $roleId,
            'token' => 'not-a-real-token',
            'kind' => 'transcript',
            'school' => $slug,
            'tenant' => 'not-a-real-school',
            default => $test->recordIds[$parameter] ?? throw new LogicException("Route {$route->uri()} has a {{$parameter}} parameter the isolation suite does not know how to fill: add it to isolationCall()."),
        };
        $uri = str_replace('{'.$parameter.'}', (string) $value, $uri);
    }

    $host = $slug === null ? config('protrixx.central_domain') : $slug.'.'.config('protrixx.central_domain');
    $path = $route->getDomain() !== null && str_starts_with($route->getDomain(), '{school}.') ? preg_replace('#^\{school\}\.[^/]*/?#', '', $uri) : $uri;

    return $test->withHeaders($headers)->call($route->methods()[0], "http://{$host}/".ltrim((string) $path, '/'));
}
