<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Access\Actions\AddNewRoleAbilities;
use App\Domain\Platform\Models\Tenant;
use Illuminate\Console\Command;

/** Run after a deployment that introduces abilities. Safe to repeat. */
class AddNewRoleAbilitiesCommand extends Command
{
    protected $signature = 'roles:add-new-abilities';

    protected $description = "Give every school's built-in roles the abilities introduced since it was set up (each batch once)";

    public function handle(AddNewRoleAbilities $add): int
    {
        $updated = 0;
        foreach (Tenant::query()->lazyById() as $school) {
            $updated += $add->handle($school) > 0 ? 1 : 0;
        }

        $this->info("Schools updated: {$updated}.");

        return self::SUCCESS;
    }
}
