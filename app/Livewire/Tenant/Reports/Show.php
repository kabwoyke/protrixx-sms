<?php

declare(strict_types=1);

namespace App\Livewire\Tenant\Reports;

use App\Domain\Access\PermissionCatalogue as P;
use App\Domain\Reports\Actions\ChangeReportStatus;
use App\Domain\Reports\Actions\GenerateReports;
use App\Domain\Reports\Actions\RenderReports;
use App\Domain\Reports\Actions\SaveReportRemark;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportAccess;
use App\Domain\Reports\ReportStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    #[Locked]
    public string $runId = '';

    /** @var array<string, string> report id => what is in its remark box */
    public array $remarks = [];

    public string $headRemark = '';

    public function mount(ReportRun $reportRun): void
    {
        $this->authorizeView();
        $this->runId = $reportRun->id;
        $this->run();
        $this->fillRemarks();
    }

    public function saveRemark(string $reportId, SaveReportRemark $save): void
    {
        Gate::authorize(P::REPORTS_PREPARE);
        $this->resetErrorBag();
        $report = app(ReportAccess::class)->reports()->where('report_run_id', $this->runId)->whereKey($reportId)->firstOrFail();
        $save->handle($report, $this->remarks[$reportId] ?? '');
    }

    public function sign(ChangeReportStatus $status): void
    {
        $this->report($status->sign($this->run(), null, $this->headRemark));
    }

    public function unsign(ChangeReportStatus $status): void
    {
        $this->report($status->unsign($this->run()));
    }

    public function publish(ChangeReportStatus $status): void
    {
        $this->report($status->publish($this->run()));
    }

    public function unpublish(ChangeReportStatus $status): void
    {
        $this->report($status->unpublish($this->run()));
    }

    public function makePdfs(RenderReports $render): void
    {
        $this->report($render->handle($this->run()));
    }

    public function regenerate(GenerateReports $generate): void
    {
        $this->resetErrorBag();
        $run = $this->run()->load(['classGroup', 'term', 'exam']);
        $generate->handle($run->classGroup, $run->term, $run->exam);
        $this->fillRemarks();
        session()->flash('status', __('ui.reports.regenerated'));
    }

    public function render(ReportAccess $access): View
    {
        $this->authorizeView();
        $run = $this->run()->load(['classGroup.level', 'classGroup.stream', 'term.academicYear', 'exam']);
        $reports = $access->reports()->with('learner')->where('report_run_id', $run->id)->get()
            ->sortBy(fn (Report $r): string => $r->learner->first_name.' '.$r->learner->last_name)->values();

        return view('livewire.tenant.reports.show', [
            'run' => $run,
            'reports' => $reports,
            'counts' => array_merge(array_fill_keys(array_column(ReportStatus::cases(), 'value'), 0), $reports->countBy(fn (Report $r): string => $r->status->value)->all()),
            'rendering' => $reports->where('render_status', 'pending')->count(),
            'ready' => $reports->whereNotNull('file_path')->count(),
            'failed' => $reports->where('render_status', 'failed')->count(),
            'canPrepare' => Gate::allows(P::REPORTS_PREPARE),
            'canSign' => Gate::allows(P::REPORTS_SIGN),
            'canManage' => Gate::allows(P::REPORTS_MANAGE),
        ])->title(__('ui.reports.title'));
    }

    private function run(): ReportRun
    {
        return app(ReportAccess::class)->runs()->whereKey($this->runId)->firstOrFail();
    }

    private function fillRemarks(): void
    {
        $this->remarks = app(ReportAccess::class)->reports()->where('report_run_id', $this->runId)->get()
            ->mapWithKeys(fn (Report $r): array => [$r->id => (string) ($r->snapshot['comment'] ?? '')])->all();
    }

    private function report(int $count): void
    {
        session()->flash('status', __('ui.reports.moved', ['count' => $count]));
    }

    private function authorizeView(): void
    {
        abort_unless(Gate::any([P::REPORTS_PREPARE, P::REPORTS_SIGN, P::REPORTS_MANAGE]), 403);
    }
}
