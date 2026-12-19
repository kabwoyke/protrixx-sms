<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One row of the append-only audit trail. Written only by RecordAudit; the database itself
 * refuses updates and deletes (see the migration), and this model refuses them too.
 *
 * Reads are scoped to the current school and fail closed with no school set. The platform
 * console reads across schools only through App\Support\Tenancy\CrossTenant.
 *
 * @property string $id
 * @property string|null $tenant_id
 * @property string $actor_type user | platform_admin | system
 * @property string|null $actor_id
 * @property string|null $impersonator_id
 * @property string $action
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $ip
 * @property string|null $request_id
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    /** created_at keeps microseconds so rows from one request stay in order. */
    protected $dateFormat = 'Y-m-d H:i:s.u';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id', 'actor_type', 'actor_id', 'impersonator_id', 'action',
        'entity_type', 'entity_id', 'before', 'after', 'ip', 'request_id',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope);

        static::updating(static fn () => throw new LogicException('The audit log is append-only.'));
        static::deleting(static fn () => throw new LogicException('The audit log is append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'created_at' => 'datetime'];
    }
}
