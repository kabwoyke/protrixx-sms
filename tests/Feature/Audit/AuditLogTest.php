<?php

declare(strict_types=1);

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\Campus;
use App\Domain\Platform\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\CrossTenant;
use App\Support\Tenancy\Exceptions\NoTenantContext;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create();
    $this->b = Tenant::factory()->create();
    $this->user = User::factory()->create();
    $this->audit = fn (string $action = 'test.happened', ...$args) => app(RecordAudit::class)->handle($action, ...$args);
});

afterEach(fn () => Tenancy::clear());

describe('the database refuses to rewrite history', function (): void {
    beforeEach(function (): void {
        $this->row = Tenancy::run($this->a->id, fn () => ($this->audit)('test.original', actor: AuditActor::user($this->user->id)));
    });

    it('blocks an UPDATE even from raw SQL', function (): void {
        expect(fn () => DB::table('audit_logs')->where('id', $this->row->id)->update(['action' => 'test.tampered']))
            ->toThrow(QueryException::class, 'append-only');

        expect(DB::table('audit_logs')->where('id', $this->row->id)->value('action'))->toBe('test.original');
    });

    it('blocks a DELETE even from raw SQL', function (): void {
        expect(fn () => DB::table('audit_logs')->where('id', $this->row->id)->delete())
            ->toThrow(QueryException::class, 'append-only');

        expect(DB::table('audit_logs')->where('id', $this->row->id)->exists())->toBeTrue();
    });

    it('blocks a mass UPDATE or DELETE of every row', function (): void {
        expect(fn () => DB::table('audit_logs')->update(['actor_id' => null]))->toThrow(QueryException::class)
            ->and(fn () => DB::table('audit_logs')->delete())->toThrow(QueryException::class);
    });

    it('is also refused by the model, before the database is reached', function (): void {
        Tenancy::run($this->a->id, function (): void {
            $row = AuditLog::query()->firstOrFail();

            expect(fn () => $row->update(['action' => 'x']))->toThrow(LogicException::class)
                ->and(fn () => $row->delete())->toThrow(LogicException::class);
        });
    });
});

describe('what a row records', function (): void {
    it('stores who, what, where, when and which request', function (): void {
        Context::add('request_id', 'req-123');

        $row = Tenancy::run($this->a->id, fn () => ($this->audit)('thing.done', Campus::factory()->create(['name' => 'North']), ['a' => 1], ['a' => 2], AuditActor::user($this->user->id), ip: '203.0.113.7'));

        expect($row->tenant_id)->toBe($this->a->id)
            ->and($row->actor_type)->toBe('user')
            ->and($row->actor_id)->toBe($this->user->id)
            ->and($row->impersonator_id)->toBeNull()
            ->and($row->action)->toBe('thing.done')
            ->and($row->entity_type)->toBe('campus')
            ->and($row->entity_id)->toBeString()->toHaveLength(26)
            ->and($row->before)->toBe(['a' => 1])
            ->and($row->after)->toBe(['a' => 2])
            ->and($row->ip)->toBe('203.0.113.7')
            ->and($row->request_id)->toBe('req-123')
            ->and($row->created_at)->not->toBeNull();
    });

    it('masks personal and secret values before storing them', function (): void {
        $row = Tenancy::run($this->a->id, fn () => ($this->audit)('user.changed', before: ['email' => 'old@example.test', 'phone' => '+254700000001', 'note' => 'call 0712345678', 'role' => 'bursar'], after: ['password' => 'hunter2', 'role' => 'teacher']));

        expect($row->before)->toBe(['email' => '[redacted]', 'phone' => '[redacted]', 'note' => 'call [redacted]', 'role' => 'bursar'])
            ->and($row->after)->toBe(['password' => '[redacted]', 'role' => 'teacher']);
        expect(DB::table('audit_logs')->get()->toJson())->not->toContain('hunter2')->not->toContain('old@example.test')->not->toContain('0700000001');
    });

    it('records the system as the actor when nobody is signed in', function (): void {
        $row = Tenancy::run($this->a->id, fn () => ($this->audit)('job.ran'));

        expect($row->actor_type)->toBe('system')->and($row->actor_id)->toBeNull();
    });

    it('takes the signed-in user as the actor by default', function (): void {
        $this->actingAs($this->user);

        $row = Tenancy::run($this->a->id, fn () => ($this->audit)('thing.done'));

        expect($row->actor_type)->toBe('user')->and($row->actor_id)->toBe($this->user->id);
    });

    it('names the real person behind an impersonated action', function (): void {
        Context::add('impersonator_id', 'platform-admin-01');
        $this->actingAs($this->user);

        $row = Tenancy::run($this->a->id, fn () => ($this->audit)('thing.done'));

        expect($row->actor_id)->toBe($this->user->id)->and($row->impersonator_id)->toBe('platform-admin-01');
    });

    it('has no school for a platform-level action', function (): void {
        $row = ($this->audit)('platform.console_login', actor: new AuditActor(AuditActor::PLATFORM_ADMIN, 'admin-1'));

        expect($row->tenant_id)->toBeNull()->and($row->actor_type)->toBe('platform_admin');
    });
});

describe('who can read the trail', function (): void {
    beforeEach(function (): void {
        Tenancy::run($this->a->id, fn () => ($this->audit)('only.in.a'));
        Tenancy::run($this->b->id, fn () => ($this->audit)('only.in.b'));
        ($this->audit)('only.platform');
    });

    it('shows a school only its own rows', function (): void {
        expect(Tenancy::run($this->a->id, fn () => AuditLog::query()->pluck('action')->all()))->toBe(['only.in.a'])
            ->and(Tenancy::run($this->b->id, fn () => AuditLog::query()->pluck('action')->all()))->toBe(['only.in.b']);
    });

    it('fails closed with no school set instead of showing everything', function (): void {
        expect(fn () => AuditLog::query()->count())->toThrow(NoTenantContext::class);
    });

    it('gives the platform console the whole trail, including rows with no school', function (): void {
        expect(CrossTenant::auditLogs()->pluck('action')->sort()->values()->all())->toBe(['only.in.a', 'only.in.b', 'only.platform']);
    });

    it('cannot be asked for another school\'s row by id', function (): void {
        $bRow = CrossTenant::auditLogs()->where('action', 'only.in.b')->firstOrFail();

        expect(Tenancy::run($this->a->id, fn () => AuditLog::query()->find($bRow->id)))->toBeNull();
    });
});

describe('models that audit themselves', function (): void {
    it('records create, update and delete with only the fields that changed', function (): void {
        Tenancy::run($this->a->id, function (): void {
            $campus = Campus::factory()->create(['name' => 'North']);
            $campus->update(['name' => 'North Wing']);
            $campus->update(['name' => 'North Wing']);
            $campus->delete();

            $rows = AuditLog::query()->where('entity_type', 'campus')->orderBy('id')->get();

            expect($rows->pluck('action')->all())->toBe(['campus.created', 'campus.updated', 'campus.deleted'])
                ->and($rows[0]->after['name'])->toBe('North')
                ->and($rows[1]->before)->toBe(['name' => 'North'])
                ->and($rows[1]->after)->toBe(['name' => 'North Wing'])
                ->and($rows[2]->before['name'])->toBe('North Wing')
                ->and($rows[1]->after)->not->toHaveKey('updated_at');
        });
    });
});
