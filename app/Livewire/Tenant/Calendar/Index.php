<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Calendar;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Calendar\Actions\ImportEvents;
use App\Domain\Calendar\Actions\SaveEvent;
use App\Domain\Calendar\EventKind;
use App\Domain\Calendar\Models\CalendarEvent;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\Term;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** One year's school calendar: term dates and everything between them. */
#[Layout('layouts.app')]
class Index extends Component
{
    use WithFileUploads;

    #[Url]
    public string $year = '';

    public string $kind = 'event';

    public string $title = '';

    public string $startsOn = '';

    public string $endsOn = '';

    #[Locked]
    public ?string $editingId = null;

    public ?TemporaryUploadedFile $file = null;

    /** @var list<array{row: int, title: string, starts_on: string, status: string, error: string}> shown only */
    public array $report = [];

    public bool $imported = false;

    public function mount(): void
    {
        $this->ensureView();
        $years = AcademicYear::query()->orderByDesc('year')->get();
        $this->year = $years->firstWhere('id', $this->year)->id
            ?? $years->firstWhere('year', (int) now()->year)->id
            ?? $years->first()->id ?? '';
    }

    public function updatedYear(): void
    {
        $this->cancel();
        $this->reset('file', 'report', 'imported');
    }

    public function updatedFile(): void
    {
        $this->reset('report', 'imported');
    }

    public function save(SaveEvent $save): void
    {
        $this->resetErrorBag();
        $save->handle(
            $this->academicYear(),
            ['kind' => $this->kind, 'title' => $this->title, 'starts_on' => $this->startsOn, 'ends_on' => $this->endsOn],
            $this->editingId === null ? null : $this->event($this->editingId),
        );
        $this->cancel();
    }

    public function edit(string $eventId): void
    {
        abort_unless(Gate::allows(P::CALENDAR_MANAGE), 403);
        $event = $this->event($eventId);
        $this->editingId = $event->id;
        $this->kind = $event->kind->value;
        $this->title = $event->title;
        $this->startsOn = $event->starts_on->toDateString();
        $this->endsOn = $event->ends_on->toDateString();
    }

    public function cancel(): void
    {
        $this->reset('kind', 'title', 'startsOn', 'endsOn', 'editingId');
        $this->resetErrorBag();
    }

    public function delete(string $eventId, SaveEvent $save): void
    {
        $save->delete($this->event($eventId));
    }

    public function check(ImportEvents $import): void
    {
        $this->run($import, true);
    }

    public function import(ImportEvents $import): void
    {
        $this->run($import, false);
    }

    public function render(): View
    {
        $this->ensureView();

        return view('livewire.tenant.calendar.index', [
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'entries' => $this->entries(),
            'kinds' => EventKind::cases(),
            'canManage' => Gate::allows(P::CALENDAR_MANAGE),
        ])->title(__('ui.calendar.title'));
    }

    private function run(ImportEvents $import, bool $dryRun): void
    {
        $this->resetErrorBag();
        $this->validate(['file' => ['required']]);
        if ($this->file === null) {
            return;
        }

        $this->report = $import->handle($this->academicYear(), $this->file, $dryRun);
        $this->imported = ! $dryRun;
    }

    /**
     * Opening and closing days from the terms, mixed with the entries, in date order.
     *
     * @return Collection<int, array{id: string|null, kind: string, title: string, starts_on: string, ends_on: string}>
     */
    private function entries(): Collection
    {
        $terms = Term::query()->where('academic_year_id', $this->year)->get()->flatMap(fn (Term $t): array => [
            $this->entry(null, 'opening', (string) __('ui.calendar.opens', ['number' => $t->number]), $t->starts_on, $t->starts_on),
            $this->entry(null, 'closing', (string) __('ui.calendar.closes', ['number' => $t->number]), $t->ends_on, $t->ends_on),
        ]);
        $events = CalendarEvent::query()->where('academic_year_id', $this->year)->get()
            ->map(fn (CalendarEvent $e): array => $this->entry($e->id, $e->kind->value, $e->title, $e->starts_on, $e->ends_on));

        return collect([...$terms->all(), ...$events->all()])->sortBy([['starts_on', 'asc'], ['title', 'asc']])->values();
    }

    /** @return array{id: string|null, kind: string, title: string, starts_on: string, ends_on: string} */
    private function entry(?string $id, string $kind, string $title, Carbon $from, Carbon $to): array
    {
        return ['id' => $id, 'kind' => $kind, 'title' => $title, 'starts_on' => $from->toDateString(), 'ends_on' => $to->toDateString()];
    }

    private function academicYear(): AcademicYear
    {
        return AcademicYear::query()->findOrFail($this->year);
    }

    private function event(string $id): CalendarEvent
    {
        return CalendarEvent::query()->findOrFail($id);
    }

    private function ensureView(): void
    {
        abort_unless(Gate::any([P::CALENDAR_VIEW, P::CALENDAR_MANAGE]), 403);
    }
}
