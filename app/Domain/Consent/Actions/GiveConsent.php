<?php

declare(strict_types=1);

namespace App\Domain\Consent\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Support\Time\Clock;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Records that consent was given: by one of the learner's own guardians, or by the learner
 * themselves once adult. Recording it again while one is open changes nothing.
 */
final class GiveConsent
{
    public const ADULT_AGE = 18;

    /**
     * @throws ValidationException
     */
    public function handle(Learner $learner, ConsentPurpose $purpose, ?string $guardianId, string $givenOn): Consent
    {
        Gate::authorize(PermissionCatalogue::CONSENT_MANAGE);

        $today = Clock::display(now())->toDateString();
        Validator::make(['given_on' => $givenOn], ['given_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today]])->validate();

        if ($guardianId === null && $learner->date_of_birth->age < self::ADULT_AGE) {
            throw ValidationException::withMessages(['guardian_id' => __('ui.consent.guardian_required')]);
        }
        if ($guardianId !== null && ! LearnerGuardian::query()->where('learner_id', $learner->id)->where('guardian_id', $guardianId)->exists()) {
            throw ValidationException::withMessages(['guardian_id' => __('ui.consent.not_their_guardian')]);
        }

        return DB::transaction(function () use ($learner, $purpose, $guardianId, $givenOn): Consent {
            Learner::query()->whereKey($learner->id)->lockForUpdate()->first();

            return Consent::query()->where('learner_id', $learner->id)->where('purpose', $purpose)->whereNull('withdrawn_at')->first()
                ?? Consent::query()->create([
                    'learner_id' => $learner->id,
                    'purpose' => $purpose,
                    'guardian_id' => $guardianId,
                    'given_on' => $givenOn,
                    'recorded_by_user_id' => Auth::id(),
                ]);
        });
    }
}
