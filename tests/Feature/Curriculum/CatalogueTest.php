<?php

declare(strict_types=1);

use App\Domain\Curriculum\Actions\LoadCatalogue;
use App\Domain\Curriculum\Models\CatalogueOutcome;
use App\Domain\Curriculum\Models\CatalogueStrand;
use App\Domain\Curriculum\Models\CatalogueSubject;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->reference = storage_path('framework/testing/kicd-'.uniqid());
    File::ensureDirectoryExists($this->reference);
});

afterEach(fn () => File::deleteDirectory($this->reference));

/** @param array<string, mixed> $subject */
function catalogueFile(string $directory, array $subject, string $band = 'junior'): void
{
    File::put("{$directory}/real-{$band}.json", json_encode([
        'curriculum' => 'cbc', 'band' => $band, 'version' => 't1', 'source' => 'test fixture', 'subjects' => [$subject],
    ], JSON_THROW_ON_ERROR));
}

it('loads stubs, flagged and plainly named, where no reference is supplied, and can be run again', function (): void {
    $first = app(LoadCatalogue::class)->handle($this->reference);
    $counts = [CatalogueSubject::query()->count(), CatalogueOutcome::query()->count()];
    app(LoadCatalogue::class)->handle($this->reference);

    expect($first['stubs'])->toHaveCount(6)
        ->and([CatalogueSubject::query()->count(), CatalogueOutcome::query()->count()])->toBe($counts)
        ->and(CatalogueSubject::query()->where('is_stub', false)->count())->toBe(0)
        ->and(CatalogueSubject::query()->get()->every(fn (CatalogueSubject $s): bool => str_starts_with($s->name, 'STUB ')))->toBeTrue();
});

it('prefers a real file for its band, and retires what it replaces without deleting', function (): void {
    app(LoadCatalogue::class)->handle($this->reference);
    catalogueFile($this->reference, ['code' => 'real', 'name' => 'Fixture subject', 'strands' => [['code' => '1', 'name' => 'Fixture strand']]]);

    $result = app(LoadCatalogue::class)->handle($this->reference);

    $junior = CatalogueSubject::query()->where('band', 'junior');
    expect($result['stubs'])->not->toContain('cbc/junior')
        ->and((clone $junior)->whereNull('retired_at')->pluck('name')->all())->toBe(['Fixture subject'])
        ->and((clone $junior)->whereNotNull('retired_at')->count())->toBe(4)
        ->and(CatalogueStrand::query()->where('name', 'Fixture strand')->exists())->toBeTrue();
});

it('changes nothing when any file is wrong, and says which', function (): void {
    catalogueFile($this->reference, ['code' => 'ok', 'name' => 'Fixture subject']);
    catalogueFile($this->reference, ['code' => 'bad'], 'senior');

    expect(fn () => app(LoadCatalogue::class)->handle($this->reference))->toThrow(RuntimeException::class, 'real-senior.json')
        ->and(CatalogueSubject::query()->count())->toBe(0);
});

it('runs from the command line and warns about stubs', function (): void {
    $this->artisan('curriculum:load')->expectsOutputToContain('STUB content')->assertSuccessful();
});
