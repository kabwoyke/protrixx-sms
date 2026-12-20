<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Privacy;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Privacy\Actions\CloseDataRequest;
use App\Domain\Privacy\Actions\EraseLearner;
use App\Domain\Privacy\Actions\ExportLearnerData;
use App\Domain\Privacy\Actions\OpenDataRequest;
use App\Domain\Privacy\Actions\SetProcessingRestriction;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use App\Support\Time\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public string $admissionNo = '';

    public string $type = 'export';

    public string $requestedBy = '';

    public string $receivedOn = '';

    public string $note = '';

    /** Typed back before an erasure; checked against the learner on the server. */
    public string $confirmation = '';

    public function mount(): void
    {
        abort_unless(Gate::allows(P::DSR_MANAGE), 403);
        $this->receivedOn = Clock::display(now())->toDateString();
    }

    public function open(OpenDataRequest $open): void
    {
        $open->handle($this->admissionNo, $this->type, $this->requestedBy, $this->receivedOn, $this->note);
        $this->reset('admissionNo', 'requestedBy', 'note');
        $this->resetPage();
    }

    public function export(string $requestId, ExportLearnerData $export): StreamedResponse
    {
        $learner = $this->request($requestId)->learner;
        abort_if($learner === null, 404);
        $data = $export->handle($learner);

        return response()->streamDownload(
            function () use ($data): void {
                echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            },
            'learner-data-'.str_replace('/', '-', $learner->admission_no).'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function restrict(string $requestId, bool $restricted, SetProcessingRestriction $set): void
    {
        $learner = $this->request($requestId)->learner;
        abort_if($learner === null, 404);
        $set->handle($learner, $restricted);
    }

    public function close(string $requestId, bool $completed, CloseDataRequest $close): void
    {
        $close->handle($this->request($requestId), $completed);
    }

    public function erase(string $requestId, EraseLearner $erase): void
    {
        $erase->handle($this->request($requestId), $this->confirmation);
        $this->reset('confirmation');
    }

    public function render(): View
    {
        abort_unless(Gate::allows(P::DSR_MANAGE), 403);

        return view('livewire.tenant.privacy.index', [
            'requests' => DataSubjectRequest::query()->with('learner')->orderByDesc('received_on')->orderByDesc('id')->paginate(20),
            'types' => RequestType::cases(),
        ])->title(__('ui.privacy.title'));
    }

    private function request(string $id): DataSubjectRequest
    {
        abort_unless(Gate::allows(P::DSR_MANAGE), 403);

        return DataSubjectRequest::query()->with('learner')->findOrFail($id);
    }
}
