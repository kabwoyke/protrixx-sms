<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use App\Domain\Classes\Models\ClassGroup;
use App\Domain\Learners\Models\Guardian;
use App\Domain\Learners\Models\Learner;
use App\Support\Phone\PhoneNumber;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Cleans and checks learner rows against the school and against each other. Everything it needs is
 * loaded once, so 2,000 rows cost a handful of queries. Build a new one for each run: it remembers
 * the rows it has already accepted.
 */
final class LearnerRowChecker
{
    private const UNIQUE = ['admission_no', 'upi', 'knec_assessment_no', 'birth_certificate_no'];

    private const MAX_LENGTHS = [
        'admission_no' => 40, 'first_name' => 60, 'middle_name' => 60, 'last_name' => 60, 'upi' => 30, 'knec_assessment_no' => 30,
        'birth_certificate_no' => 30, 'previous_school' => 120, 'guardian_name' => 120, 'guardian_email' => 120,
    ];

    /** @var array<string, array<string, true>> values already used, per unique column */
    private array $taken = [];

    /** @var array<string, true> name and birth date */
    private array $people = [];

    /** @var array<string, ClassGroup> */
    private array $classes = [];

    /** @var array<string, string> lowercased county => its proper spelling */
    private array $counties = [];

    /** @var array<string, string> phone => guardian id */
    public readonly array $guardiansByPhone;

    public function __construct(?string $academicYearId)
    {
        foreach (Learner::withTrashed()->get([...self::UNIQUE, 'first_name', 'last_name', 'date_of_birth']) as $learner) {
            foreach (self::UNIQUE as $column) {
                if ($learner->getAttribute($column) !== null) {
                    $this->taken[$column][mb_strtolower((string) $learner->getAttribute($column))] = true;
                }
            }
            $this->people[$this->person($learner->first_name, $learner->last_name, $learner->date_of_birth->toDateString())] = true;
        }

        if ($academicYearId !== null) {
            foreach (ClassGroup::query()->with(['level', 'stream'])->where('academic_year_id', $academicYearId)->get() as $class) {
                $this->classes[mb_strtolower($class->displayName())] = $class;
            }
        }

        foreach ((array) config('kenya.counties') as $county) {
            $this->counties[mb_strtolower((string) $county)] = (string) $county;
        }

        $this->guardiansByPhone = Guardian::query()->whereNotNull('phone')->pluck('id', 'phone')->all();
    }

    /**
     * @param  array<string, string>  $row
     * @return array{data: array<string, string>, errors: list<string>, class: ClassGroup|null}
     */
    public function check(array $row): array
    {
        $data = [];
        foreach (LearnerColumns::ALL as $column) {
            $data[$column] = trim((string) ($row[$column] ?? ''));
        }
        $errors = [];
        $error = function (string $key, string $column) use (&$errors): void {
            $errors[] = __('ui.imports.errors.'.$key, ['column' => $column]);
        };

        foreach (LearnerColumns::REQUIRED as $column) {
            if ($data[$column] === '') {
                $error('required', $column);
            }
        }
        foreach (self::MAX_LENGTHS as $column => $max) {
            if (mb_strlen($data[$column]) > $max) {
                $error('too_long', $column);
            }
        }

        $data['gender'] = match (mb_strtolower($data['gender'])) {
            'f', 'female' => 'female',
            'm', 'male' => 'male',
            default => $data['gender'] === '' ? '' : '?',
        };
        if ($data['gender'] === '?') {
            $error('gender', 'gender');
        }

        if ($data['date_of_birth'] !== '') {
            $date = $this->date($data['date_of_birth']);
            $date === null ? $error('date', 'date_of_birth') : $data['date_of_birth'] = $date;
        }

        if ($data['admission_no'] !== '' && preg_match('/^[A-Za-z0-9\-\/]+$/', $data['admission_no']) !== 1) {
            $error('characters', 'admission_no');
        }
        foreach (['upi', 'knec_assessment_no', 'birth_certificate_no'] as $column) {
            if ($data[$column] !== '' && preg_match('/^[A-Za-z0-9\-\/ ]+$/', $data[$column]) !== 1) {
                $error('characters', $column);
            }
        }

        if ($data['county'] !== '') {
            $county = $this->counties[mb_strtolower($data['county'])] ?? null;
            $county === null ? $error('county', 'county') : $data['county'] = $county;
        }

        $class = null;
        if ($data['class'] !== '') {
            $class = $this->classes[mb_strtolower($data['class'])] ?? null;
            if ($class === null) {
                $error('class', 'class');
            }
        }

        $errors = [...$errors, ...$this->checkGuardian($data)];

        foreach (self::UNIQUE as $column) {
            if ($data[$column] !== '' && isset($this->taken[$column][mb_strtolower($data[$column])])) {
                $error('taken', $column);
            }
        }
        $person = $this->person($data['first_name'], $data['last_name'], $data['date_of_birth']);
        if (isset($this->people[$person])) {
            $error('duplicate', 'first_name');
        }

        // Only an accepted row claims its values, so one bad row does not condemn a good twin.
        if ($errors === []) {
            foreach (self::UNIQUE as $column) {
                if ($data[$column] !== '') {
                    $this->taken[$column][mb_strtolower($data[$column])] = true;
                }
            }
            $this->people[$person] = true;
        }

        return ['data' => $data, 'errors' => $errors, 'class' => $class];
    }

    /**
     * @param  array<string, string>  $data
     * @return list<string>
     */
    private function checkGuardian(array &$data): array
    {
        if ($data['guardian_name'].$data['guardian_phone'].$data['guardian_email'].$data['guardian_relationship'] === '') {
            return [];
        }

        $errors = [];
        if ($data['guardian_name'] === '') {
            $errors[] = __('ui.imports.errors.required', ['column' => 'guardian_name']);
        }
        $data['guardian_relationship'] = mb_strtolower($data['guardian_relationship']);
        if (! in_array($data['guardian_relationship'], (array) config('kenya.relationships'), true)) {
            $errors[] = __('ui.imports.errors.relationship', ['column' => 'guardian_relationship']);
        }
        if ($data['guardian_email'] !== '' && filter_var($data['guardian_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = __('ui.imports.errors.email', ['column' => 'guardian_email']);
        }
        if ($data['guardian_phone'] !== '') {
            // A spreadsheet that treated the number as a number drops its leading zero.
            $typed = preg_match('/^[17]\d{8}$/', $data['guardian_phone']) === 1 ? '0'.$data['guardian_phone'] : $data['guardian_phone'];
            $phone = PhoneNumber::normalize($typed);
            $phone === null ? $errors[] = __('ui.imports.errors.phone', ['column' => 'guardian_phone']) : $data['guardian_phone'] = $phone;
        }

        return $errors;
    }

    /** Accepts 2016-03-04, 04/03/2016 (day first) or a spreadsheet's date number. */
    private function date(string $value): ?string
    {
        if (preg_match('/^\d{5}(\.\d+)?$/', $value) === 1) {
            $date = CarbonImmutable::instance(Date::excelToDateTimeObject((float) $value));
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $date = CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]);
        } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $date = CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1]);
        } else {
            return null;
        }

        return $date === null || $date->isFuture() || $date->year < 1980 ? null : $date->toDateString();
    }

    private function person(string $first, string $last, string $born): string
    {
        return mb_strtolower($first.'|'.$last.'|'.$born);
    }
}
