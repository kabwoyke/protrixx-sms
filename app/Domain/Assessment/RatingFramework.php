<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * The core competencies, values and contemporary issues learners are rated on, and the rating
 * scale. It is curriculum content, so it is read from the supplied reference file, and from a
 * clearly marked stub where none has been supplied.
 */
final class RatingFramework
{
    public const AREAS = ['competency', 'value', 'pci'];

    /** @var array{version: string, stub: bool, scale: list<array{code: string, name: array<string, string>}>, items: list<array{code: string, area: string, name: array<string, string>}>}|null */
    private ?array $data = null;

    public function __construct(private readonly ?string $referenceFile = null, private readonly ?string $stubFile = null) {}

    public function version(): string
    {
        return $this->data()['version'];
    }

    public function isStub(): bool
    {
        return $this->data()['stub'];
    }

    /** @return array<string, string> code => name in the current language */
    public function scale(): array
    {
        return array_column(array_map(fn (array $s): array => [$s['code'], $this->name($s['name'])], $this->data()['scale']), 1, 0);
    }

    /** @return array<string, array<string, string>> area => code => name */
    public function areas(): array
    {
        $areas = [];
        foreach ($this->data()['items'] as $item) {
            $areas[$item['area']][$item['code']] = $this->name($item['name']);
        }

        return $areas;
    }

    /** @return array<string, string> code => area */
    public function codes(): array
    {
        return array_column($this->data()['items'], 'area', 'code');
    }

    /** @param  array<string, string>  $name */
    private function name(array $name): string
    {
        return $name[app()->getLocale()] ?? $name['en'];
    }

    /** @return array{version: string, stub: bool, scale: list<array{code: string, name: array<string, string>}>, items: list<array{code: string, area: string, name: array<string, string>}>} */
    private function data(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        $reference = $this->referenceFile ?? base_path('docs/reference/ratings/framework.json');
        $supplied = is_file($reference);
        $path = $supplied ? $reference : ($this->stubFile ?? database_path('curriculum/ratings.stub.json'));
        $data = json_decode((string) file_get_contents($path), true);

        $validator = Validator::make(is_array($data) ? $data : [], [
            'version' => ['required', 'string', 'max:40'],
            'stub' => ['boolean'],
            'scale' => ['required', 'array', 'min:2'],
            'scale.*.code' => ['required', 'string', 'max:10', 'distinct'],
            'scale.*.name.en' => ['required', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.code' => ['required', 'string', 'max:40', 'distinct'],
            'items.*.area' => ['required', 'in:'.implode(',', self::AREAS)],
            'items.*.name.en' => ['required', 'string'],
        ]);
        if ($validator->fails()) {
            throw new RuntimeException(basename($path).': '.implode(' ', $validator->errors()->all()));
        }

        return $this->data = [
            'version' => $data['version'],
            'stub' => ! $supplied || ($data['stub'] ?? false),
            'scale' => array_values($data['scale']),
            'items' => array_values($data['items']),
        ];
    }
}
