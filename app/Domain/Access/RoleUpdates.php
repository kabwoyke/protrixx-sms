<?php

declare(strict_types=1);

namespace App\Domain\Access;

use App\Domain\Access\PermissionCatalogue as P;

/**
 * Abilities introduced after schools were already running, in batches. Each school takes a batch
 * once, so an ability it removes afterwards stays removed. Add a new batch; never change an old one.
 */
final class RoleUpdates
{
    /** @return array<string, list<string>> batch key => abilities */
    public static function all(): array
    {
        return [
            '2026-12-assessment' => [P::GRADING_MANAGE, P::ASSESSMENTS_ENTER, P::ASSESSMENTS_MANAGE],
            '2026-12-reports' => [P::REPORTS_PREPARE, P::REPORTS_SIGN, P::REPORTS_MANAGE, P::ANALYTICS_VIEW],
        ];
    }
}
