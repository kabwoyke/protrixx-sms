<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Actions\RenderReports;
use App\Domain\Reports\Actions\ZipReports;
use App\Domain\Reports\Jobs\RenderReport;
use App\Domain\Reports\Models\Report;
use App\Domain\Reports\Models\ReportRun;
use App\Domain\Reports\ReportDocument;
use App\Domain\Reports\ReportFiles;
use App\Livewire\Tenant\Reports\Index;
use App\Livewire\Tenant\Reports\Show;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'cards-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);
    Storage::fake('local');

    foreach (['Principal' => 'head', 'Bursar' => 'bursar'] as $role => $key) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
    }
    $this->run_ = ReportRun::factory()->create(['class_group_id' => ClassGroup::factory()->create()->id]);
    $this->report = Report::factory()->create(['report_run_id' => $this->run_->id, 'learner_id' => Learner::factory()->create(['admission_no' => 'C/1'])->id]);
    $this->actingAs($this->head);
});

/** A snapshot with something in every part of a layout. */
function snapshot(string $template): array
{
    $subject = ['subject' => 'Test Subject', 'status' => 'graded', 'absent' => false, 'percent' => '70', 'band' => 'ME', 'points' => '6', 'position' => 1,
        'components' => [['type' => 'end_term', 'weight' => 100, 'percent' => '70']]];

    return [
        'template' => $template, 'band' => 'junior', 'level' => 'Grade 7', 'class' => 'Grade 7', 'year' => 2031, 'term' => 1, 'exam' => null,
        'learner' => ['name' => 'Test Learner', 'admission_no' => 'C/1', 'upi' => 'U1', 'assessment_no' => null],
        'subjects' => [$subject, ['status' => 'incomplete', 'percent' => null, 'band' => null, 'points' => null] + $subject],
        'overall' => $template === '844-1' ? ['status' => 'graded', 'grade' => 'B', 'mean' => '9.0000', 'points' => '63', 'marks' => '490'] : null,
        'class_position' => 2, 'form_position' => 3, 'ratings' => [['area' => 'value', 'item' => 'Test value', 'rating' => 'ME']], 'ratings_stub' => true,
        'comment' => 'Well <b>done</b>', 'schemes' => [['id' => 'x', 'name' => 'Test scheme', 'version' => 1, 'bands' => [['code' => 'ME', 'label' => 'Meets']]]],
    ];
}

it('prints both layouts, escaping what people typed', function (string $template): void {
    $this->report->update(['snapshot' => snapshot($template)]);
    [$view, $data] = app(ReportDocument::class)->view($this->report->fresh());

    $html = view($view, $data)->render();

    expect($html)->toContain('Test Subject', 'Well &lt;b&gt;done&lt;/b&gt;', 'NOT SIGNED', 'Provisional layout', 'Mpangilio wa muda')
        ->not->toContain('ui.card.');
})->with(['cbc-1', '844-1']);

it('queues only what has no file, and marks a failure for retry', function (): void {
    Queue::fake();

    expect(app(RenderReports::class)->handle($this->run_))->toBe(1)->and(app(RenderReports::class)->handle($this->run_))->toBe(0);
    Queue::assertPushed(RenderReport::class, 1);

    (new RenderReport($this->report->id))->failed(null);
    expect($this->report->fresh()->render_status)->toBe('failed')->and(app(RenderReports::class)->handle($this->run_))->toBe(1);
});

it('draws a file through the job', function (): void {
    Pdf::fake();
    $this->report->update(['snapshot' => snapshot('cbc-1'), 'render_status' => 'pending']);

    app()->call([new RenderReport($this->report->id), 'handle']);

    expect($this->report->fresh())->render_status->toBe('done')->file_path->toStartWith("tenants/{$this->school->id}/reports/");
});

it('zips a whole class or nothing', function (): void {
    expect(fn () => app(ZipReports::class)->handle($this->run_))->toThrow(ValidationException::class);

    Storage::disk(ReportFiles::DISK)->put('tenants/x/a.pdf', '%PDF test');
    $this->report->update(['file_path' => 'tenants/x/a.pdf']);
    $path = app(ZipReports::class)->handle($this->run_);

    $zip = new ZipArchive;
    $zip->open($path);
    expect($zip->numFiles)->toBe(1)->and($zip->getNameIndex(0))->toStartWith('C-1-');
    $zip->close();
    unlink($path);

    $this->get(route('reports.card', $this->report->id))->assertOk()->assertDownload('report-C-1.pdf');
});

it('works from the screens, and is closed to others', function (): void {
    Pdf::fake();
    Queue::fake();

    Livewire::test(Index::class)->assertOk()
        ->set('signature', UploadedFile::fake()->image('s.png', 200, 80))->call('saveImages')->assertHasNoErrors();
    expect(Tenant::current()->fresh()->signature_path)->toStartWith("tenants/{$this->school->id}/signoff/");

    Livewire::test(Show::class, ['reportRun' => $this->run_])
        ->set("remarks.{$this->report->id}", 'Good term.')->call('saveRemark', $this->report->id)
        ->set('headRemark', 'Keep it up.')->call('sign')->call('publish')->call('makePdfs')->assertHasNoErrors();
    expect($this->report->fresh())->status->value->toBe('published')->head_remark->toBe('Keep it up.')->signature_path->not->toBeNull();

    $this->actingAs($this->bursar);
    Livewire::test(Index::class)->assertForbidden();
    $this->get(route('reports.card', $this->report->id))->assertForbidden();
});
