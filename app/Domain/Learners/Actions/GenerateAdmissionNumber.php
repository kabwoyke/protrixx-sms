<?php

declare(strict_types=1);

namespace App\Domain\Learners\Actions;

use App\Domain\Learners\Models\AdmissionCounter;
use App\Domain\Learners\Models\Learner;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Hands out the next admission number in the school's own format ({YYYY} for the year, a run of
 * N for a zero-padded running number). The counter row is locked inside a transaction, so two
 * people admitting at once never get the same number. Numbers a school typed in by hand are
 * skipped, never reused.
 */
final class GenerateAdmissionNumber
{
    public function __construct(private readonly TenantSettings $settings) {}

    public function handle(int $year): string
    {
        $format = (string) $this->settings->get(SettingCatalogue::ADMISSION_NUMBER_FORMAT);
        $scope = str_contains($format, '{YYYY}') ? (string) $year : 'all';

        return DB::transaction(function () use ($format, $scope, $year): string {
            $counter = $this->lockedCounter($scope);

            do {
                $counter->last_number++;
                $candidate = $this->render($format, $year, $counter->last_number);
            } while (Learner::withTrashed()->where('admission_no', $candidate)->exists());

            $counter->save();

            return $candidate;
        });
    }

    public function render(string $format, int $year, int $number): string
    {
        $withYear = str_replace('{YYYY}', (string) $year, $format);

        return (string) preg_replace_callback('/\{(N{1,8})\}/', fn (array $m): string => str_pad((string) $number, strlen($m[1]), '0', STR_PAD_LEFT), $withYear);
    }

    private function lockedCounter(string $scope): AdmissionCounter
    {
        try {
            AdmissionCounter::query()->firstOrCreate(['scope' => $scope], ['last_number' => 0]);
        } catch (UniqueConstraintViolationException) {
            // Another request created it first; the locked read below picks it up.
        }

        return AdmissionCounter::query()->where('scope', $scope)->lockForUpdate()->firstOrFail();
    }
}
