<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\AuditActor;
use App\Domain\Audit\Models\AuditLog;
use App\Support\Logging\RedactSensitiveData;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;

/**
 * The only way a row enters the audit trail. Values are passed through the central redaction
 * (personal and secret fields are masked) before they are stored, so the trail says THAT a phone
 * number changed without keeping the number.
 */
final class RecordAudit
{
    public function __construct(private readonly RedactSensitiveData $redactor) {}

    /**
     * @param  string  $action  dotted and stable, for example auth.login or role.updated
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  string|null  $tenantId  defaults to the current school, or none for platform-level actions
     */
    public function handle(
        string $action,
        ?Model $entity = null,
        ?array $before = null,
        ?array $after = null,
        ?AuditActor $actor = null,
        ?string $tenantId = null,
        ?string $ip = null,
    ): AuditLog {
        $actor ??= AuditActor::current();
        $entityKey = $entity?->getKey();

        return AuditLog::query()->create([
            'tenant_id' => $tenantId ?? Tenancy::current(),
            'actor_type' => $actor->type,
            'actor_id' => $actor->id,
            'impersonator_id' => $actor->impersonatorId,
            'action' => $action,
            'entity_type' => $entity === null ? null : Str::snake(class_basename($entity)),
            'entity_id' => is_string($entityKey) ? $entityKey : null,
            'before' => $before === null ? null : $this->redactor->redactArray($before),
            'after' => $after === null ? null : $this->redactor->redactArray($after),
            'ip' => $ip ?? request()->ip(),
            'request_id' => is_string($requestId = Context::get('request_id')) ? $requestId : null,
        ]);
    }
}
