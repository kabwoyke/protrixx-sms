<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\AuditActor;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\Rules\SchoolSlug;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Opens a new school: the school itself, its standard roles, and its first Principal. The
 * Principal gets a one-time link to choose a password; the link is returned for the console to
 * show once and is never stored or audited.
 */
final class CreateSchool
{
    public function __construct(private readonly ProvisionSchoolRoles $roles, private readonly RecordAudit $audit) {}

    /**
     * @return array{school: Tenant, setup_url: string}
     *
     * @throws ValidationException
     */
    public function handle(PlatformAdmin $by, string $name, string $slug, string $principalName, string $principalEmail): array
    {
        $data = Validator::make(
            ['name' => $name, 'slug' => Str::lower(trim($slug)), 'principal_name' => $principalName, 'principal_email' => Str::lower(trim($principalEmail))],
            [
                'name' => ['required', 'string', 'min:3', 'max:120'],
                'slug' => ['required', 'string', new SchoolSlug, 'unique:tenants,slug'],
                'principal_name' => ['required', 'string', 'min:2', 'max:120'],
                'principal_email' => ['required', 'email:rfc', 'max:120'],
            ],
        )->validate();

        [$school, $user] = DB::transaction(function () use ($data, $by): array {
            $school = Tenant::query()->create(['name' => $data['name'], 'slug' => $data['slug']]);
            $this->roles->handle($school);

            $user = User::query()->where('email', $data['principal_email'])->first()
                ?? User::query()->create(['name' => $data['principal_name'], 'email' => $data['principal_email'], 'password' => Str::random(40)]);

            Tenancy::run($school->id, function () use ($user): void {
                SchoolMembership::query()->create(['user_id' => $user->id, 'status' => 'active']);
                $user->assignRole('Principal');
            });

            $this->audit->handle('tenant.created', $school, null, ['name' => $school->name, 'slug' => $school->slug, 'principal_user_id' => $user->id], AuditActor::platformAdmin($by->id), $school->id);

            return [$school, $user];
        });

        $token = Password::broker()->createToken($user);
        $setupUrl = Tenancy::run($school->id, fn (): string => route('password.reset', ['school' => $school->slug, 'token' => $token, 'email' => $user->email]));

        return ['school' => $school, 'setup_url' => $setupUrl];
    }
}
