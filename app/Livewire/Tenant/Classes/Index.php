<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Classes;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Classes\Actions\SaveClassGroup;
use App\Domain\Classes\Actions\SaveStream;
use App\Domain\Classes\Actions\SyncLevels;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Level;
use App\Domain\Classes\Models\Stream;
use App\Domain\Learners\VisibleLearners;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\School\Models\AcademicYear;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $academicYearId = '';

    public string $streamName = '';

    public string $levelId = '';

    public string $streamId = '';

    public string $teacherId = '';

    public function mount(): void
    {
        abort_unless(Gate::any([P::CLASSES_VIEW, P::CLASSES_MANAGE]), 403);
        $this->academicYearId = (string) AcademicYear::query()->orderByDesc('year')->value('id');
    }

    public function addStream(SaveStream $save): void
    {
        $this->ensureCanManage();
        $save->handle($this->streamName);
        $this->reset('streamName');
    }

    public function addClass(SaveClassGroup $save): void
    {
        $this->ensureCanManage();
        $save->handle($this->academicYearId, $this->levelId, $this->streamId ?: null, $this->teacherId ?: null);
        $this->reset('levelId', 'streamId', 'teacherId');
    }

    public function setTeacher(string $classId, string $membershipId, SaveClassGroup $save): void
    {
        $this->ensureCanManage();
        $class = ClassGroup::query()->findOrFail($classId);
        $save->handle($class->academic_year_id, $class->level_id, $class->stream_id, $membershipId ?: null, $class->id);
    }

    public function addLegacyForms(SyncLevels $sync): void
    {
        $this->ensureCanManage();
        $sync->handle([SyncLevels::LEGACY]);
    }

    public function render(): View
    {
        return view('livewire.tenant.classes.index', [
            'years' => AcademicYear::query()->orderByDesc('year')->get(),
            'levels' => Level::query()->orderBy('position')->get(),
            'streams' => Stream::query()->orderBy('name')->get(),
            'teachers' => SchoolMembership::query()->with('user')->where('status', 'active')->get()->sortBy(fn (SchoolMembership $m): string => mb_strtolower($m->user->name ?? ''))->values(),
            'classes' => ClassGroup::query()->with(['level', 'stream', 'classTeacher.user'])->where('academic_year_id', $this->academicYearId)->get()->sortBy(fn (ClassGroup $c): string => sprintf('%05d%s', $c->level->position, $c->stream->name ?? ''))->values(),
            'canManage' => Gate::allows(P::CLASSES_MANAGE),
            'openable' => Gate::allows(P::LEARNERS_VIEW) ? app(VisibleLearners::class)->classes()->pluck('id')->all() : [],
        ])->title(__('ui.classes.title'));
    }

    private function ensureCanManage(): void
    {
        abort_unless(Gate::allows(P::CLASSES_MANAGE), 403);
    }
}
