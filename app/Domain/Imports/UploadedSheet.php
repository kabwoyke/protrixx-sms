<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/** An uploaded sheet, read as text so a CSV's leading zeros survive. Formulas are not run. */
final class UploadedSheet extends StringValueBinder implements ToArray, WithCustomValueBinder
{
    /** @param array<int, mixed> $array */
    public function array(array $array): void {}
}
