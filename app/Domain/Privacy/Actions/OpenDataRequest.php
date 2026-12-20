<?php

declare(strict_types=1);

namespace App\Domain\Privacy\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Learners\Models\Learner;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Support\Time\Clock;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Logs a request as received. Nothing happens to the learner's data until it is acted on. */
final class OpenDataRequest
{
    /**
     * @throws ValidationException
     */
    public function handle(string $admissionNo, string $type, string $requestedBy, string $receivedOn, ?string $note = null): DataSubjectRequest
    {
        Gate::authorize(PermissionCatalogue::DSR_MANAGE);

        Validator::make(
            ['type' => $type, 'requested_by' => $requestedBy, 'received_on' => $receivedOn, 'note' => $note],
            [
                'type' => ['required', Rule::enum(RequestType::class)],
                'requested_by' => ['required', 'string', 'max:120'],
                'received_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Clock::display(now())->toDateString()],
                'note' => ['nullable', 'string', 'max:500'],
            ],
        )->validate();

        $learner = Learner::query()->where('admission_no', trim($admissionNo))->first()
            ?? throw ValidationException::withMessages(['admission_no' => __('ui.privacy.no_learner')]);

        return DataSubjectRequest::query()->create([
            'learner_id' => $learner->id,
            'type' => $type,
            'requested_by' => trim($requestedBy),
            'received_on' => $receivedOn,
            'note' => $note === '' ? null : $note,
        ]);
    }
}
