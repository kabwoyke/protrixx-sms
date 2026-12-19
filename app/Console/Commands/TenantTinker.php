<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Tenancy\RunsInTenant;
use Illuminate\Console\Command;

/**
 * Tinker inside one school's context, so tenant scopes work. Raw database queries still bypass
 * them: use fake demo data only (CLAUDE.md section 2).
 */
class TenantTinker extends Command
{
    use RunsInTenant;

    protected $signature = 'tenant:tinker {tenant : School slug or id} {--execute= : Run this PHP and exit}';

    protected $description = 'Open tinker with a school set as the current tenant (local data only)';

    public function handle(): int
    {
        $execute = $this->option('execute');

        $result = $this->runInTenant((string) $this->argument('tenant'), function () use ($execute): int {
            $arguments = is_string($execute) && $execute !== '' ? ['--execute' => $execute] : [];

            return $this->call('tinker', $arguments);
        });

        return is_int($result) ? $result : self::FAILURE;
    }
}
