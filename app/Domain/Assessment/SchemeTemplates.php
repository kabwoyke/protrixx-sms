<?php

declare(strict_types=1);

namespace App\Domain\Assessment;

/** The templates in grading-spec/schemes a school can start from. */
final class SchemeTemplates
{
    /**
     * @return array<string, array<string, mixed>> template id => scheme
     */
    public function all(): array
    {
        $templates = [];
        foreach (glob(base_path('grading-spec/schemes/*.json')) ?: [] as $file) {
            /** @var array<string, mixed> $scheme */
            $scheme = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $templates[basename($file, '.json')] = $scheme;
        }

        return $templates;
    }

    /**
     * Whether a template's boundaries are placeholders that a school has not yet replaced.
     *
     * @param  array<string, mixed>  $definition
     */
    public function isUnchangedPlaceholder(string $templateId, array $definition): bool
    {
        $template = $this->all()[$templateId] ?? null;

        return $template !== null && $template['status'] === 'stub' && $this->bounds($template) === $this->bounds($definition);
    }

    /**
     * @param  array<string, mixed>  $scheme
     * @return array<string, array{string, string}>
     */
    private function bounds(array $scheme): array
    {
        $bounds = [];
        /** @var list<array{code: string, min: string, max: string}> $bands */
        $bands = $scheme['bands'];
        foreach ($bands as $band) {
            $bounds[$band['code']] = [$band['min'], $band['max']];
        }
        ksort($bounds);

        return $bounds;
    }
}
