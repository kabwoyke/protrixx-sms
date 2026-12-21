<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Assessment;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Assessment\Actions\SaveCommentBankEntry;
use App\Domain\Assessment\Models\CommentBankEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class CommentBank extends Component
{
    use WithPagination;

    public string $english = '';

    public string $kiswahili = '';

    public function mount(): void
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);
    }

    public function add(SaveCommentBankEntry $save): void
    {
        $this->resetErrorBag();
        $save->handle($this->english, $this->kiswahili);
        $this->reset('english', 'kiswahili');
    }

    public function delete(string $entryId, SaveCommentBankEntry $save): void
    {
        $save->delete(CommentBankEntry::query()->findOrFail($entryId));
    }

    public function render(): View
    {
        Gate::authorize(P::ASSESSMENTS_MANAGE);

        return view('livewire.tenant.assessment.comment-bank', [
            'entries' => CommentBankEntry::query()->orderByDesc('created_at')->orderByDesc('id')->paginate(20),
        ])->title(__('ui.ratings.bank'));
    }
}
