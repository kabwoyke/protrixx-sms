<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Support\Phone\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Links a guardian to a learner. A guardian with the same phone number already in this school is
 * reused, so one parent of three learners is one person with three links. Only one link per
 * learner may be the primary payer.
 */
final class SaveGuardian
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(Learner $learner, array $input, ?LearnerGuardian $link = null): LearnerGuardian
    {
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email:rfc', 'max:120'],
            'preferred_language' => ['required', Rule::in(array_keys((array) config('protrixx.locales')))],
            'relationship' => ['required', Rule::in((array) config('kenya.relationships'))],
            'is_primary_payer' => ['boolean'],
            'is_emergency_contact' => ['boolean'],
        ])->validate();

        $phone = ($data['phone'] ?? '') === '' ? null : PhoneNumber::normalize((string) $data['phone']);
        if (($data['phone'] ?? '') !== '' && $phone === null) {
            throw ValidationException::withMessages(['phone' => __('validation.phone', ['attribute' => 'phone number'])]);
        }
        $email = ($data['email'] ?? '') === '' ? null : mb_strtolower(trim((string) $data['email']));

        return DB::transaction(function () use ($learner, $data, $phone, $email, $link): LearnerGuardian {
            $guardian = ($link === null ? null : $link->guardian)
                ?? ($phone === null ? null : Guardian::query()->where('phone', $phone)->first())
                ?? new Guardian;
            // A guardian found by phone keeps their email when this form leaves it blank.
            $keptEmail = $link === null && $email === null ? $guardian->email : $email;
            $guardian->fill(['name' => trim($data['name']), 'phone' => $phone, 'email' => $keptEmail, 'preferred_language' => $data['preferred_language']])->save();

            if ($data['is_primary_payer'] ?? false) {
                LearnerGuardian::query()->where('learner_id', $learner->id)->when($link !== null, fn ($q) => $q->whereKeyNot($link?->id))->update(['is_primary_payer' => false]);
            }

            $attributes = ['relationship' => $data['relationship'], 'is_primary_payer' => (bool) ($data['is_primary_payer'] ?? false), 'is_emergency_contact' => (bool) ($data['is_emergency_contact'] ?? false)];

            if ($link !== null) {
                $link->fill($attributes)->save();

                return $link;
            }

            return LearnerGuardian::query()->updateOrCreate(['learner_id' => $learner->id, 'guardian_id' => $guardian->id], $attributes);
        });
    }
}
