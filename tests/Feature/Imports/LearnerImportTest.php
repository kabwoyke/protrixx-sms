<?php

declare(strict_types=1);

use App\Domain\Access\Actions\ProvisionSchoolRoles;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Classes\Models\Level;
use App\Domain\Imports\Actions\CheckLearnerImport;
use App\Domain\Imports\Actions\CommitLearnerImport;
use App\Domain\Imports\Actions\ExportLearners;
use App\Domain\Imports\Actions\RollbackImport;
use App\Domain\Imports\LearnerColumns;
use App\Domain\Imports\Models\ImportBatch;
use App\Domain\Imports\Models\ImportRow;
use App\Domain\Imports\SheetData;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Domain\Learners\Models\LearnerGuardian;
use App\Domain\Platform\Models\SchoolMembership;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\Models\AcademicYear;
use App\Livewire\Tenant\Imports\Index;
use App\Livewire\Tenant\Imports\Show;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as Spreadsheet;

beforeEach(function (): void {
    $this->a = Tenant::factory()->create(['slug' => 'import-a']);
    $this->b = Tenant::factory()->create(['slug' => 'import-b']);
    (new ProvisionSchoolRoles)->handle($this->a);
    (new ProvisionSchoolRoles)->handle($this->b);

    Tenancy::set($this->a->id);
    URL::defaults(['school' => 'import-a']);
    $this->users = [];
    foreach (['Registrar', 'Class Teacher'] as $role) {
        $user = User::factory()->create();
        SchoolMembership::factory()->create(['user_id' => $user->id]);
        $user->assignRole($role);
        $this->users[$role] = $user;
    }

    $this->year = AcademicYear::factory()->create(['year' => 2030, 'starts_on' => '2030-01-06', 'ends_on' => '2030-10-25']);
    $level = Level::factory()->create(['code' => 'grade_4', 'name' => 'Grade 4']);
    $this->class = ClassGroup::factory()->create(['level_id' => $level->id, 'academic_year_id' => $this->year->id]);
    $this->actingAs($this->users['Registrar']);
});

afterEach(function (): void {
    Tenancy::clear();
    URL::defaults(['school' => null]);
});

/** @param array<string, string> $values */
function sheetRow(array $values = []): array
{
    $row = ['first_name' => 'Amani', 'last_name' => 'Kamau', 'gender' => 'M', 'date_of_birth' => '2016-03-04', ...$values];

    return array_map(fn (string $column): string => $row[$column] ?? '', LearnerColumns::ALL);
}

/** @param list<list<string>> $rows */
function csvUpload(array $rows, array $header = LearnerColumns::ALL): UploadedFile
{
    $handle = fopen('php://temp', 'r+');
    foreach ([$header, ...$rows] as $row) {
        fputcsv($handle, $row, ',', '"', '');
    }
    rewind($handle);

    return UploadedFile::fake()->createWithContent('learners.csv', (string) stream_get_contents($handle));
}

/** @param list<list<string>> $rows */
function checked(array $rows): ImportBatch
{
    return app(CheckLearnerImport::class)->handle(csvUpload($rows), test()->year->id);
}

describe('the dry run', function (): void {
    it('changes nothing and says what is wrong, row by row', function (): void {
        Learner::factory()->create(['admission_no' => 'A1']);

        $batch = checked([
            sheetRow(),
            sheetRow(['first_name' => '', 'gender' => 'x', 'date_of_birth' => '31/02/2016']),
            sheetRow(['first_name' => 'Bahati', 'admission_no' => 'a1', 'class' => 'Grade 9', 'county' => 'Atlantis']),
            sheetRow(),
            sheetRow(['first_name' => 'Chausiku', 'guardian_phone' => '12']),
        ]);
        $errors = ImportRow::query()->whereNotNull('errors')->orderBy('row_number')->get()->mapWithKeys(fn (ImportRow $r): array => [$r->row_number => implode(' ', $r->errors ?? [])]);

        expect([$batch->total_rows, $batch->error_rows])->toBe([5, 4])
            ->and($errors->keys()->all())->toBe([3, 4, 5, 6])
            ->and($errors[3])->toContain('first_name is empty', 'gender must be', 'date_of_birth is not')
            ->and($errors[4])->toContain('admission_no is already used', 'No class', '47 counties')
            ->and($errors[5])->toContain('already exists')
            ->and($errors[6])->toContain('guardian_name is empty', 'not a Kenyan phone')
            ->and(Learner::query()->count())->toBe(1)
            ->and(DB::table('import_rows')->value('data'))->not->toContain('Amani');
    });

    it('refuses a file without the required columns or without rows', function (): void {
        expect(fn () => app(CheckLearnerImport::class)->handle(csvUpload([['x']], ['name']), null))->toThrow(ValidationException::class)
            ->and(fn () => checked([]))->toThrow(ValidationException::class);
    });

    it('reads an Excel file too', function (): void {
        $content = Spreadsheet::raw(new SheetData([LearnerColumns::ALL, sheetRow(['admission_no' => '0007'])]), Excel::XLSX);

        app(CheckLearnerImport::class)->handle(UploadedFile::fake()->createWithContent('learners.xlsx', $content), null);

        expect(ImportRow::query()->sole()->data['admission_no'])->toBe('0007');
    });
});

describe('committing', function (): void {
    it('imports the good rows with guardians and classes, numbering the blank ones', function (): void {
        $guardian = ['guardian_name' => 'Grace Kamau', 'guardian_phone' => '0700000123', 'guardian_relationship' => 'Mother', 'class' => 'grade 4'];
        $batch = checked([
            sheetRow([...$guardian, 'date_of_birth' => '04/03/2016']),
            sheetRow([...$guardian, 'first_name' => 'Baraka', 'admission_no' => '0001', 'guardian_phone' => '700000123']),
            sheetRow(['first_name' => '']),
        ]);

        expect(app(CommitLearnerImport::class)->handle($batch))->toBe(2)
            ->and(Learner::query()->orderBy('first_name')->pluck('admission_no')->all())->toBe(['0002', '0001'])
            ->and(Learner::query()->where('first_name', 'Amani')->sole()->date_of_birth->toDateString())->toBe('2016-03-04')
            ->and(Guardian::query()->sole()->phone)->toBe('+254700000123')
            ->and(LearnerGuardian::query()->count())->toBe(2)
            ->and(Enrolment::query()->where('class_group_id', $this->class->id)->count())->toBe(2)
            ->and(ImportRow::query()->whereNotNull('data')->whereNotNull('learner_id')->count())->toBe(0)
            ->and(AuditLog::query()->where('action', 'import.committed')->count())->toBe(1)
            ->and(fn () => app(CommitLearnerImport::class)->handle($batch))->toThrow(ValidationException::class);
    });

    it('checks again, so a learner added since the dry run is not doubled', function (): void {
        $batch = checked([sheetRow(), sheetRow(['first_name' => 'Baraka'])]);
        Learner::factory()->create(['first_name' => 'Amani', 'last_name' => 'Kamau', 'date_of_birth' => '2016-03-04']);

        expect(app(CommitLearnerImport::class)->handle($batch))->toBe(1)
            ->and($batch->fresh()->error_rows)->toBe(1)
            ->and(Learner::query()->count())->toBe(2);
    });
});

describe('rolling back', function (): void {
    it('removes what the import created, so the same file can be imported again', function (): void {
        $existing = Guardian::factory()->create(['phone' => '+254700000999']);
        $rows = [
            sheetRow(['guardian_name' => 'Grace', 'guardian_phone' => '0700000123', 'guardian_relationship' => 'mother', 'class' => 'Grade 4']),
            sheetRow(['first_name' => 'Baraka', 'guardian_name' => 'Known', 'guardian_phone' => '0700000999', 'guardian_relationship' => 'father']),
        ];
        $batch = checked($rows);
        app(CommitLearnerImport::class)->handle($batch);

        app(RollbackImport::class)->handle($batch);

        expect(Learner::withTrashed()->count())->toBe(0)
            ->and(Guardian::withTrashed()->pluck('id')->all())->toBe([$existing->id])
            ->and(Enrolment::query()->count())->toBe(0)
            ->and($batch->fresh()->status)->toBe('rolled_back')
            ->and(checked($rows)->error_rows)->toBe(0);
    });

    it('refuses once any imported learner has been worked on', function (): void {
        $batch = checked([sheetRow(), sheetRow(['first_name' => 'Baraka'])]);
        app(CommitLearnerImport::class)->handle($batch);
        $this->travel(5)->seconds();
        Learner::query()->where('first_name', 'Amani')->sole()->update(['county' => 'Kisumu']);

        expect(fn () => app(RollbackImport::class)->handle($batch))->toThrow(ValidationException::class)
            ->and(Learner::query()->count())->toBe(2);
    });
});

describe('export', function (): void {
    it('gives back the template columns and records it, without photos or medical notes', function (): void {
        app(CommitLearnerImport::class)->handle(checked([sheetRow(['class' => 'Grade 4', 'guardian_name' => 'Grace', 'guardian_phone' => '0700000123', 'guardian_relationship' => 'mother'])]));

        $rows = app(ExportLearners::class)->handle('full');

        expect($rows[0])->toBe(LearnerColumns::ALL)
            ->and($rows[1])->toContain('Amani', 'Grade 4', '+254700000123')
            ->and(app(ExportLearners::class)->handle('nemis')[0])->toBe(ExportLearners::NEMIS_STUB)
            ->and(AuditLog::query()->where('action', 'learners.exported')->count())->toBe(2);
    });

    it('defuses formulas but leaves phone numbers alone', function (): void {
        expect(SheetData::safe('=HYPERLINK("x")'))->toStartWith("'")
            ->and(SheetData::safe('@cmd'))->toStartWith("'")
            ->and(SheetData::safe('+1+1'))->toStartWith("'")
            ->and(SheetData::safe('+254700000123'))->toBe('+254700000123');
    });

    it('downloads the template and the export', function (): void {
        $this->get(route('imports.template', 'csv'))->assertOk()->assertDownload('learners-template.csv');
        $this->get(route('imports.export', 'xlsx'))->assertOk();
        $this->get(route('imports.template', 'exe'))->assertNotFound();
    });
});

describe('access and screens', function (): void {
    it('is closed without imports:run', function (): void {
        $batch = checked([sheetRow()]);
        $this->actingAs($this->users['Class Teacher']);

        expect(fn () => checked([sheetRow()]))->toThrow(AuthorizationException::class)
            ->and(fn () => app(CommitLearnerImport::class)->handle($batch))->toThrow(AuthorizationException::class)
            ->and(fn () => app(RollbackImport::class)->handle($batch))->toThrow(AuthorizationException::class)
            ->and(fn () => app(ExportLearners::class)->handle('full'))->toThrow(AuthorizationException::class);
        Livewire::test(Index::class)->assertForbidden();
    });

    it('cannot see or use another school\'s batch, year or learners', function (): void {
        [$batch, $year] = Tenancy::run($this->b->id, function (): array {
            Learner::factory()->create(['admission_no' => 'B-1', 'first_name' => 'Secret']);

            return [ImportBatch::factory()->create(), AcademicYear::factory()->create()];
        });

        expect(ImportBatch::query()->find($batch->id))->toBeNull()
            ->and(fn () => app(CheckLearnerImport::class)->handle(csvUpload([sheetRow()]), $year->id))->toThrow(ValidationException::class)
            ->and(checked([sheetRow(['admission_no' => 'B-1'])])->error_rows)->toBe(0)
            ->and(json_encode(app(ExportLearners::class)->handle('full')))->not->toContain('Secret');
    });

    it('checks, imports and undoes from the screens', function (): void {
        Livewire::test(Index::class)->set('file', csvUpload([sheetRow(), sheetRow(['first_name' => ''])]))->call('check')->assertHasNoErrors();

        Livewire::test(Show::class, ['batch' => ImportBatch::query()->sole()])
            ->assertSee('1 of 2 rows are ready')->assertSee('first_name is empty')
            ->call('commit')->assertSee('1 learners imported')
            ->call('rollback')->assertSee('This import was undone.');
    });
});

it('checks and imports 2,000 learners in under 60 seconds with a clean report', function (): void {
    $rows = [];
    for ($i = 1; $i <= 2000; $i++) {
        $rows[] = sheetRow([
            'first_name' => "Learner{$i}", 'class' => 'Grade 4', 'county' => 'Nairobi', 'guardian_name' => "Parent {$i}",
            'guardian_phone' => sprintf('+2547000%05d', $i), 'guardian_relationship' => 'mother',
        ]);
    }
    $file = csvUpload($rows);

    $started = hrtime(true);
    $batch = app(CheckLearnerImport::class)->handle($file, $this->year->id);
    $count = app(CommitLearnerImport::class)->handle($batch);
    $seconds = (hrtime(true) - $started) / 1e9;

    expect($count)->toBe(2000)
        ->and($batch->fresh()->error_rows)->toBe(0)
        ->and(Learner::query()->count())->toBe(2000)
        ->and(Enrolment::query()->count())->toBe(2000)
        ->and($seconds)->toBeLessThan(60.0);
});
