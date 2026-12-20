<?php

declare(strict_types=1);

namespace App\Domain\Privacy\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Privacy\Models\DataSubjectRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Marks a request dealt with, or turned down. A closed request is never reopened or changed. */
final class CloseDataRequest
{
    public function handle(DataSubjectRequest $request, bool $completed = true): void
    {
        Gate::authorize(PermissionCatalogue::DSR_MANAGE);
        self::mustBeOpen($request);

        $request->fill(['status' => $completed ? 'completed' : 'rejected', 'closed_at' => now(), 'handled_by_user_id' => Auth::id()])->save();
    }

    public static function mustBeOpen(DataSubjectRequest $request): void
    {
        if ($request->status !== 'open') {
            throw ValidationException::withMessages(['request' => __('ui.privacy.closed')]);
        }
    }
}
