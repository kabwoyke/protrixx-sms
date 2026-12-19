<?php

declare(strict_types=1);

namespace App\Domain\Access\Actions;

use App\Domain\Access\Exceptions\CannotGrantMoreThanYouHold;
use App\Models\User;

/**
 * Stops privilege escalation: a person who may manage roles still cannot hand out, to a role or to
 * a member, an ability they do not hold themselves. Without this, a Registrar could give
 * themselves the Principal's powers. A null actor means a system process (seeding, set-up) and is
 * not checked.
 */
final class EnsureActorHoldsAbilities
{
    /**
     * @param  list<string>  $abilitiesBeingGranted  only the NEW ones; abilities already held by the target are not re-checked
     */
    public function handle(?User $actor, array $abilitiesBeingGranted): void
    {
        if ($actor === null) {
            return;
        }

        $held = $actor->getAllPermissions()->pluck('name')->all();
        $missing = array_values(array_diff($abilitiesBeingGranted, $held));
        sort($missing);

        if ($missing !== []) {
            throw new CannotGrantMoreThanYouHold($missing);
        }
    }
}
