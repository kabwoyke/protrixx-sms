<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\SavedView;
use Illuminate\Support\Facades\Auth;

/** A saved view belongs to the person who saved it; nobody else may remove it. */
final class DeleteSavedView
{
    public function handle(SavedView $view): void
    {
        abort_unless($view->user_id === Auth::id(), 403);

        $view->delete();
    }
}
