<?php

declare(strict_types=1);

namespace App\Domain\Staff\Actions;

use App\Domain\Access\Actions\AssignMemberRoles;
use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Platform\SupportSession;
use App\Domain\Staff\Models\StaffProfile;
use App\Domain\Staff\Notifications\StaffInvitation;
use App\Models\User;
use App\Support\Phone\PhoneNumber;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gives a new member of staff access to this school: their account (or the one they already have),
 * a membership, roles and an employment record. It needs both staff:manage and members:manage,
 * and nobody can hand out abilities they do not hold. An email address is sent a sign-in
 * invitation; someone with only a phone sets a password through "forgot password" (no SMS is
 * sent from here). The answer is the same whether or not the person already had an account.
 */
final class InviteStaff
{
    public function __construct(
        private readonly SaveStaffProfile $profiles,
        private readonly AssignMemberRoles $roles,
        private readonly RecordAudit $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $roleIds
     *
     * @throws ValidationException
     */
    public function handle(array $input, array $roleIds): StaffProfile
    {
        SupportSession::forbid();
        Gate::authorize(PermissionCatalogue::STAFF_MANAGE);
        Gate::authorize(PermissionCatalogue::MEMBERS_MANAGE);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email:rfc', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            ...SaveStaffProfile::rules(null),
        ])->validate();

        $email = ($data['email'] ?? '') === '' ? null : mb_strtolower(trim((string) $data['email']));
        $phone = ($data['phone'] ?? '') === '' ? null : PhoneNumber::normalize((string) $data['phone']);
        if (($data['phone'] ?? '') !== '' && $phone === null) {
            throw ValidationException::withMessages(['phone' => __('validation.phone', ['attribute' => 'phone number'])]);
        }

        $byEmail = $email === null ? null : User::query()->where('email', $email)->first();
        $byPhone = $phone === null ? null : User::query()->where('phone', $phone)->first();
        if ($byEmail !== null && $byPhone !== null && $byEmail->id !== $byPhone->id) {
            throw ValidationException::withMessages(['email' => __('ui.staff.contacts_clash')]);
        }
        $existing = $byEmail ?? $byPhone;
        if ($existing !== null && SchoolMembership::query()->where('user_id', $existing->id)->exists()) {
            throw ValidationException::withMessages(['email' => __('ui.staff.already_member')]);
        }

        [$user, $profile] = DB::transaction(function () use ($data, $email, $phone, $existing, $roleIds): array {
            // An existing account is never edited: it belongs to the person, not to this school.
            $user = $existing ?? User::query()->create(['name' => trim($data['name']), 'email' => $email, 'phone' => $phone, 'password' => Str::random(40)]);
            $membership = SchoolMembership::query()->create(['user_id' => $user->id, 'status' => 'active']);

            if ($roleIds !== []) {
                $this->roles->handle($membership, $roleIds, Auth::guard('web')->user());
            }

            $profile = $this->profiles->handle($membership, $data);
            $this->audit->handle('staff.invited', $user);

            return [$user, $profile];
        });

        if ($user->email !== null) {
            $school = Tenant::current();
            $url = $existing === null
                ? route('password.reset', ['school' => $school->slug, 'token' => Password::broker()->createToken($user), 'email' => $user->email])
                : route('login', ['school' => $school->slug]);
            $user->notify(new StaffInvitation($school->name, $url, $existing === null));
        }

        return $profile;
    }
}
