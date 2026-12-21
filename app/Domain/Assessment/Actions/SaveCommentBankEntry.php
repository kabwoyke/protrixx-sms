<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Assessment\Models\CommentBankEntry;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final class SaveCommentBankEntry
{
    public function handle(string $english, string $kiswahili, ?CommentBankEntry $entry = null): CommentBankEntry
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);

        $data = Validator::make(['text_en' => trim($english) ?: null, 'text_sw' => trim($kiswahili) ?: null], [
            'text_en' => ['required_without:text_sw', 'nullable', 'string', 'max:500'],
            'text_sw' => ['nullable', 'string', 'max:500'],
        ], [], ['text_en' => __('ui.ratings.english'), 'text_sw' => __('ui.ratings.kiswahili')])->validate();

        $entry ??= new CommentBankEntry;
        $entry->fill($data)->save();

        return $entry;
    }

    public function delete(CommentBankEntry $entry): void
    {
        Gate::authorize(PermissionCatalogue::ASSESSMENTS_MANAGE);
        $entry->delete();
    }
}
