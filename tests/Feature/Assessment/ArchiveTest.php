<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Assessment\Actions\ExportArchiveResults;
use App\Domain\Assessment\Actions\ImportArchiveResults;
use App\Domain\Assessment\Actions\LearnerResults;
use App\Domain\Assessment\Actions\RollbackArchiveImport;
use App\Domain\Assessment\ArchiveColumns;
use App\Domain\Assessment\Models\ArchiveBatch;
use App\Domain\Assessment\Models\ArchiveResult;
use App\Domain\Imports\SheetData;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Livewire\Tenant\Assessment\Archive;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->school = Tenant::factory()->create(['slug' => 'archive-a']);
    (new ProvisionSchoolRoles)->handle($this->school);
    Tenancy::set($this->school->id);
    URL::defaults(['school' => $this->school->slug]);

    foreach (['Director of Studies' => 'dos', 'Subject Teacher' => 'teacher'] as $role => $key) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->{$key} = $user;
    }
    $this->learner = Learner::factory()->create(['admission_no' => 'T001']);
    $this->actingAs($this->dos);
});

/** @param list<list<string>> $rows without the header */
function archiveFile(array $rows): UploadedFile
{
    $lines = array_map(fn (array $row): string => implode(',', array_map(fn (string $cell): string => '"'.str_replace('"', '""', $cell).'"', $row)), [ArchiveColumns::ALL, ...$rows]);

    return UploadedFile::fake()->createWithContent('old.csv', implode("\n", $lines)."\n");
}

const KCPE_ROWS = [
    ['T001', 'kcpe', '2023', '', '', 'Test English', '78', '100', 'B+', ''],
    ['T001', 'kcpe', '2023', '', '', 'TOTAL', '380', '500', '', ''],
    ['T001', 'form', '2025', '2', '3', '-Elective', '61.5', '', 'C+', '7'],
];

function importArchive(array $rows, bool $dryRun = false): array
{
    return app(ImportArchiveResults::class)->handle(archiveFile($rows), $dryRun);
}

it('checks without saving, then imports the whole file', function (): void {
    expect(importArchive(KCPE_ROWS, true))->toMatchArray(['new' => 3, 'same' => 0, 'error_count' => 0, 'imported' => false])
        ->and(ArchiveResult::query()->count())->toBe(0);

    expect(importArchive(KCPE_ROWS))->toMatchArray(['new' => 3, 'imported' => true])
        ->and(ArchiveResult::query()->count())->toBe(3)
        ->and(importArchive(KCPE_ROWS))->toMatchArray(['new' => 0, 'same' => 3, 'imported' => false])
        ->and(ArchiveBatch::query()->count())->toBe(1);
});

it('takes nothing from a file with a wrong row', function (array $row): void {
    $report = importArchive([KCPE_ROWS[0], $row]);

    expect($report['imported'])->toBeFalse()->and($report['error_count'])->toBe(1)->and($report['errors'][0]['row'])->toBe(3)
        ->and(ArchiveResult::query()->count())->toBe(0);
})->with([
    'unknown learner' => [['T999', 'kcpe', '2023', '', '', 'Test', '1', '100', '', '']],
    'bad type' => [['T001', 'kcse', '2023', '', '', 'Test', '1', '100', '', '']],
    'bad year' => [['T001', 'kcpe', '23', '', '', 'Test', '1', '100', '', '']],
    'level on kcpe' => [['T001', 'kcpe', '2023', '8', '', 'Test', '1', '100', '', '']],
    'std without level' => [['T001', 'std', '2023', '', '', 'Test', '1', '100', '', '']],
    'bad term' => [['T001', 'kcpe', '2023', '', '4', 'Test', '1', '100', '', '']],
    'no subject' => [['T001', 'kcpe', '2023', '', '', '', '1', '100', '', '']],
    'nothing recorded' => [['T001', 'kcpe', '2023', '', '', 'Test', '', '100', '', '']],
    'above total' => [['T001', 'kcpe', '2023', '', '', 'Test', '101', '100', '', '']],
    'repeated' => [['T001', 'kcpe', '2023', '', '', 'test english', '1', '100', '', '']],
]);

it('does not overwrite a recorded result, and cannot be edited', function (): void {
    importArchive(KCPE_ROWS);
    $changed = KCPE_ROWS[0];
    $changed[6] = '90';

    expect(importArchive([$changed])['error_count'])->toBe(1)
        ->and(fn () => ArchiveResult::query()->firstOrFail()->update(['score' => '1']))->toThrow(QueryException::class);
});

it('round-trips: what is exported imports back the same', function (): void {
    importArchive(KCPE_ROWS);
    $exported = app(ExportArchiveResults::class)->handle();

    app(RollbackArchiveImport::class)->handle(ArchiveBatch::query()->sole());
    expect(ArchiveResult::query()->count())->toBe(0);

    importArchive(array_map(fn (array $row): array => array_map(SheetData::safe(...), $row), array_slice($exported, 1)));

    expect(app(ExportArchiveResults::class)->handle())->toBe($exported)
        ->and(ArchiveResult::query()->where('subject', '-Elective')->exists())->toBeTrue();
});

it('leaves a restricted learner out, and goes with erasure', function (): void {
    importArchive(KCPE_ROWS);
    expect(app(LearnerResults::class)->exists(collect([$this->learner->id])))->toBeTrue()
        ->and(app(LearnerResults::class)->exportRecords($this->learner->id)['archived_results'])->toHaveCount(3);

    $this->learner->forceFill(['processing_restricted_at' => now()])->save();
    expect(app(ExportArchiveResults::class)->handle())->toHaveCount(1)
        ->and(importArchive(KCPE_ROWS)['error_count'])->toBe(3);

    app(LearnerResults::class)->erase($this->learner->id);
    expect(ArchiveResult::query()->count())->toBe(0);
});

it('works from the screen, and is closed to teachers', function (): void {
    Livewire::test(Archive::class)->set('file', archiveFile(KCPE_ROWS))->call('check')->assertSet('report.new', 3)->call('import')->assertSet('report.imported', true);
    $this->get(route('archive.export'))->assertOk()->assertDownload('archive-results.csv');
    $this->get(route('learners.show', $this->learner->id))->assertOk();

    $this->actingAs($this->teacher);
    Livewire::test(Archive::class)->assertForbidden();
    $this->get(route('archive.export'))->assertForbidden();
});
