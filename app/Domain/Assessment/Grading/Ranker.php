<?php

declare(strict_types=1);

namespace App\Domain\Assessment\Grading;

/**
 * Positions with shared places: equal points and equal marks share a place and the next one is
 * skipped (1, 2, 2, 4). Points decide first, then marks. Pure.
 */
final class Ranker
{
    /**
     * @param  list<array{key: string, points: string, marks: string}>  $entries  exact decimal strings
     * @return array<string, int> key => position, best first
     */
    public function positions(array $entries): array
    {
        $scored = array_map(fn (array $entry): array => [
            'key' => $entry['key'],
            'score' => [(int) ScaledDecimal::parse($entry['points']), (int) ScaledDecimal::parse($entry['marks'])],
        ], $entries);

        usort($scored, fn (array $a, array $b): int => [$b['score'], $a['key']] <=> [$a['score'], $b['key']]);

        $positions = [];
        $previous = null;
        $position = 0;
        foreach ($scored as $index => $entry) {
            if ($entry['score'] !== $previous) {
                $position = $index + 1;
                $previous = $entry['score'];
            }
            $positions[$entry['key']] = $position;
        }

        return $positions;
    }
}
