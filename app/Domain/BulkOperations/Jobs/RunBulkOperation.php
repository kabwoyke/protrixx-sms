<?php

declare(strict_types=1);

namespace App\Domain\BulkOperations\Jobs;

use App\Domain\BulkOperations\Models\BulkOperation;
use App\Domain\Platform\Models\SchoolMembership;
use App\Models\User;
use App\Support\Tenancy\TenantAware;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Does the work as the person who asked for it, so their abilities are checked again and the audit
 * trail names them. Never retried: the actions are all-or-nothing, and a second go is the person's
 * decision.
 */
final class RunBulkOperation implements ShouldQueue
{
    use Queueable;
    use TenantAware;

    public int $tries = 1;

    /** Kept below the queue's retry_after, or a slow run would be started twice. */
    public int $timeout = 300;

    public function __construct(public readonly string $operationId)
    {
        $this->captureTenant();
    }

    public function handle(): void
    {
        $operation = BulkOperation::query()->find($this->operationId);
        if ($operation === null || $operation->status !== 'queued') {
            return;
        }

        $user = User::query()->find($operation->user_id);
        if ($user === null || ! SchoolMembership::query()->where('user_id', $user->id)->where('status', 'active')->exists()) {
            $operation->finish(__('ui.operations.failed'));

            return;
        }

        $previousUser = Auth::user();
        $previousLocale = App::getLocale();
        Auth::setUser($user);
        App::setLocale((string) ($operation->input['locale'] ?? $previousLocale));
        $operation->fill(['status' => 'running'])->save();

        try {
            $operation->fill(['result' => $operation->type->run($operation->input)]);
            $operation->finish();
        } catch (ValidationException $e) {
            $operation->finish(mb_substr((string) collect($e->errors())->flatten()->first(), 0, 500));
        } catch (Throwable $e) {
            report($e);
            $operation->finish(__('ui.operations.failed'));
        } finally {
            $previousUser === null ? Auth::forgetUser() : Auth::setUser($previousUser);
            App::setLocale($previousLocale);
        }
    }

    /** The worker killed it (timeout) or it could not start. */
    public function failed(?Throwable $exception): void
    {
        $operation = BulkOperation::query()->find($this->operationId);

        if ($operation?->isActive() === true) {
            $operation->finish(__('ui.operations.failed'));
        }
    }
}
