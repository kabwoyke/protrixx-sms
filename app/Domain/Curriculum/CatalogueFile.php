<?php

declare(strict_types=1);

namespace App\Domain\Curriculum;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * One catalogue file (format: ADR-0012), read and checked. A file is one curriculum and one level
 * band.
 */
final readonly class CatalogueFile
{
    /**
     * @param  list<array<string, mixed>>  $subjects
     */
    private function __construct(
        public string $curriculum,
        public string $band,
        public string $version,
        public string $source,
        public bool $isStub,
        public array $subjects,
    ) {}

    /**
     * @param  bool  $fromStubFolder  files there are stubs whatever they say
     *
     * @throws RuntimeException naming the file and what is wrong
     */
    public static function read(string $path, bool $fromStubFolder): self
    {
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            throw new RuntimeException(basename($path).': not valid JSON.');
        }

        $validator = Validator::make($data, self::rules());
        if ($validator->fails()) {
            throw new RuntimeException(basename($path).': '.implode(' ', $validator->errors()->all()));
        }

        return new self($data['curriculum'], $data['band'], $data['version'], $data['source'], $fromStubFolder || ($data['stub'] ?? false), array_values($data['subjects']));
    }

    /** @return array<string, mixed> */
    private static function rules(): array
    {
        $code = ['required', 'string', 'max:40', 'distinct'];
        $name = ['required', 'string', 'max:200'];

        return [
            'curriculum' => ['required', Rule::enum(CurriculumType::class)],
            'band' => ['required', Rule::in(array_keys((array) config('kenya.levels')))],
            'version' => ['required', 'string', 'max:40'],
            'source' => ['required', 'string', 'max:200'],
            'stub' => ['boolean'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.code' => $code,
            'subjects.*.name' => ['required', 'string', 'max:120'],
            'subjects.*.group' => ['nullable', 'string', 'max:60'],
            'subjects.*.pathway' => ['nullable', Rule::in((array) config('kenya.pathways'))],
            'subjects.*.strands' => ['array'],
            'subjects.*.strands.*.code' => ['required', 'string', 'max:40'],
            'subjects.*.strands.*.name' => $name,
            'subjects.*.strands.*.sub_strands' => ['array'],
            'subjects.*.strands.*.sub_strands.*.code' => ['required', 'string', 'max:40'],
            'subjects.*.strands.*.sub_strands.*.name' => $name,
            'subjects.*.strands.*.sub_strands.*.outcomes' => ['array'],
            'subjects.*.strands.*.sub_strands.*.outcomes.*.code' => ['required', 'string', 'max:40'],
            'subjects.*.strands.*.sub_strands.*.outcomes.*.text' => ['required', 'string', 'max:1000'],
        ];
    }
}
