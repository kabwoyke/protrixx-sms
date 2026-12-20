<?php

declare(strict_types=1);

namespace App\Domain\BulkOperations\Actions;

use App\Domain\BulkOperations\BulkOperationType;
use App\Domain\BulkOperations\Jobs\RunBulkOperation;
use App\Domain\BulkOperations\Models\BulkOperation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Queues one background operation. Only one of each type may be unfinished at a time. */
final class StartBulkOperation
{
    /** An operation this old was lost with its worker: it no longer blocks a new one. */
    public const STALE_MINUTES = 15;

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function handle(BulkOperationType $type, array $input): BulkOperation
    {
        Gate::authorize($type->ability());

        BulkOperation::query()->where('type', $type)->whereIn('status', ['queued', 'running'])
            ->where('updated_at', '<', now()->subMinutes(self::STALE_MINUTES))->get()
            ->each(fn (BulkOperation $lost) => $lost->finish(__('ui.operations.failed')));

        try {
            $operation = BulkOperation::query()->create(['user_id' => Auth::id(), 'type' => $type, 'input' => $input + ['locale' => app()->getLocale()]]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['operation' => __('ui.operations.busy')]);
        }

        RunBulkOperation::dispatch($operation->id);

        return $operation;
    }
}
