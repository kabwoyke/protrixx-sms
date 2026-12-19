<?php

declare(strict_types=1);

namespace App\Domain\Imports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * A sheet to write. Every cell is text, so admission numbers keep their zeros, and anything a
 * spreadsheet would run as a formula is defused.
 */
final class SheetData extends StringValueBinder implements FromArray, WithCustomValueBinder
{
    /** @param list<list<string>> $rows the header row first */
    public function __construct(private readonly array $rows) {}

    /** @return list<list<string>> */
    public function array(): array
    {
        return array_map(fn (array $row): array => array_map(self::safe(...), $row), $this->rows);
    }

    public static function safe(string $value): string
    {
        // A phone number such as +254700000000 is data, not a formula.
        return preg_match('/^[=\-@\t\r]|^\+(?!\d+$)/', $value) === 1 ? "'".$value : $value;
    }
}
