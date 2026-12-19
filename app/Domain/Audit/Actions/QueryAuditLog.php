<?php

declare(strict_types=1);

namespace App\Domain\Audit\Actions;

use App\Domain\Audit\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * The filtered view of the current school's audit trail used by the viewer and the CSV export, so
 * both always show the same rows. Newest first. The Protrixx console passes a cross-school base query.
 */
final class QueryAuditLog
{
    /**
     * @param  Builder<AuditLog>|null  $base  defaults to the current school's trail
     * @return Builder<AuditLog>
     */
    public function handle(?string $action = null, ?string $from = null, ?string $to = null, ?string $actorId = null, ?Builder $base = null): Builder
    {
        $query = ($base ?? AuditLog::query())->latest('id');

        if ($action !== null && $action !== '') {
            $escaped = addcslashes($action, '\\%_');
            $query->where('action', 'like', $escaped.'%');
        }

        if ($actorId !== null && $actorId !== '') {
            $query->where('actor_id', $actorId);
        }

        $zone = (string) config('protrixx.display_timezone');

        if ($from !== null && $from !== '' && ($start = $this->day($from, $zone)) !== null) {
            $query->where('created_at', '>=', $start->startOfDay()->utc());
        }

        if ($to !== null && $to !== '' && ($end = $this->day($to, $zone)) !== null) {
            $query->where('created_at', '<=', $end->endOfDay()->utc());
        }

        return $query;
    }

    private function day(string $value, string $zone): ?CarbonImmutable
    {
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value, $zone) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
