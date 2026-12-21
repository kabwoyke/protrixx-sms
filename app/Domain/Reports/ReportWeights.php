<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Assessment\AssessmentType;

/**
 * How much each kind of assessment counts towards a CBC term result, as the school set it. Kept as
 * "mid_term:40,end_term:60". Level-only kinds carry no mark, so they cannot be weighted.
 */
final class ReportWeights
{
    public const TYPES = [AssessmentType::Opener, AssessmentType::MidTerm, AssessmentType::EndTerm, AssessmentType::Project, AssessmentType::Practical];

    /** @return array<string, int> type => percent; empty when unset or unreadable */
    public static function parse(string $text): array
    {
        $names = array_map(fn (AssessmentType $t): string => $t->value, self::TYPES);
        $weights = [];
        foreach ($text === '' ? [] : explode(',', $text) as $part) {
            [$type, $percent] = array_pad(explode(':', $part, 2), 2, '');
            if (! in_array($type, $names, true) || isset($weights[$type]) || preg_match('/^([1-9][0-9]?|100)$/', $percent) !== 1) {
                return [];
            }
            $weights[$type] = (int) $percent;
        }

        return array_sum($weights) === 100 ? $weights : [];
    }

    /** @param array<string, string> $input type => what was typed, blank for not counted */
    public static function format(array $input): string
    {
        $parts = [];
        foreach (self::TYPES as $type) {
            $typed = trim($input[$type->value] ?? '');
            if ($typed !== '' && $typed !== '0') {
                $parts[] = $type->value.':'.$typed;
            }
        }

        return implode(',', $parts);
    }
}
