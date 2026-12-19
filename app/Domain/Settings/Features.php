<?php

declare(strict_types=1);

namespace App\Domain\Settings;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Settings\Models\TenantFeatureFlag;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Per-school feature switches, set by Protrixx staff in the console (a school cannot change its
 * own). Everything is off until switched on. The flags below belong to modules that arrive in
 * later phases; they exist so those modules can ship dark and be enabled school by school.
 */
final class Features
{
    public const PARENT_PORTAL = 'parent_portal';

    public const OFFLINE_MARK_ENTRY = 'offline_mark_entry';

    public const SMS_NOTIFICATIONS = 'sms_notifications';

    private const TTL_SECONDS = 3600;

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::PARENT_PORTAL, self::OFFLINE_MARK_ENTRY, self::SMS_NOTIFICATIONS];
    }

    /** Whether the CURRENT school has the feature on. */
    public static function enabled(string $flag): bool
    {
        self::assertKnown($flag);

        return (bool) (self::stored()[$flag] ?? false);
    }

    /**
     * Every flag for the current school.
     *
     * @return array<string, bool>
     */
    public static function forCurrentSchool(): array
    {
        $flags = [];
        foreach (self::all() as $flag) {
            $flags[$flag] = self::enabled($flag);
        }

        return $flags;
    }

    /** Switches a feature for a school and records who did it. */
    public static function set(string $tenantId, string $flag, bool $enabled, AuditActor $actor): void
    {
        self::assertKnown($flag);

        Tenancy::run($tenantId, function () use ($tenantId, $flag, $enabled, $actor): void {
            $before = self::enabled($flag);

            if ($before === $enabled) {
                return;
            }

            DB::transaction(function () use ($flag, $enabled, $before, $actor, $tenantId): void {
                TenantFeatureFlag::query()->updateOrCreate(['flag' => $flag], ['enabled' => $enabled]);
                app(RecordAudit::class)->handle('feature.changed', null, [$flag => $before], [$flag => $enabled], $actor, $tenantId);
            });

            Cache::forget(Tenancy::cacheKey('features'));
        });
    }

    private static function assertKnown(string $flag): void
    {
        if (! in_array($flag, self::all(), true)) {
            throw new InvalidArgumentException("Unknown feature flag [{$flag}].");
        }
    }

    /**
     * @return array<string, bool>
     */
    private static function stored(): array
    {
        /** @var array<string, bool> */
        return Cache::remember(Tenancy::cacheKey('features'), self::TTL_SECONDS, fn (): array => TenantFeatureFlag::query()->pluck('enabled', 'flag')->map(fn ($v): bool => (bool) $v)->all());
    }
}
