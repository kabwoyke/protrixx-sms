<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Identity\Support\PasswordRules;
use App\Domain\Platform\Models\PlatformAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates a member of Protrixx staff for the console. This is the only way one comes to exist:
 * there is no sign-up page. The admin sets up two-step verification at first sign-in.
 */
class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:create-admin {email : Work email} {name : Full name} {--password= : Only for scripts; omit to be asked}';

    protected $description = 'Create a Protrixx console admin (two-step verification is set up at first sign-in)';

    public function handle(RecordAudit $audit): int
    {
        $password = (string) ($this->option('password') ?: $this->secret('Password (min 10 characters, letters and numbers)'));

        $validator = Validator::make(
            ['email' => strtolower((string) $this->argument('email')), 'name' => $this->argument('name'), 'password' => $password],
            ['email' => ['required', 'email:rfc', 'max:254', 'unique:platform_admins,email'], 'name' => ['required', 'string', 'min:2', 'max:120'], 'password' => PasswordRules::new()],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = PlatformAdmin::query()->create(['email' => strtolower((string) $this->argument('email')), 'name' => (string) $this->argument('name'), 'password' => $password]);
        $audit->handle('platform.admin_created', actor: AuditActor::system(), after: ['admin_id' => $admin->id], tenantId: null);

        $this->info("Created console admin {$admin->email}. They will set up two-step verification at first sign-in.");

        return self::SUCCESS;
    }
}
