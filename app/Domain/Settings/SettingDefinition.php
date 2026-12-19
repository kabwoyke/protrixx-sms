<?php

declare(strict_types=1);

namespace App\Domain\Settings;

/**
 * What one setting is: its type, default and validation. Definitions live in code
 * (SettingCatalogue); a school's chosen values live in the database.
 */
final readonly class SettingDefinition
{
    /**
     * @param  'bool'|'int'|'string'  $type
     * @param  list<mixed>  $rules  Laravel validation rules for the value
     */
    public function __construct(
        public string $key,
        public string $type,
        public bool|int|string $default,
        public array $rules,
        public string $group,
    ) {}

    /**
     * Form and API input arrives as text ("1", "on"); this turns it into the setting's type when it
     * clearly is one, and leaves anything else untouched so validation can reject it.
     */
    public function normalize(mixed $value): mixed
    {
        return match ($this->type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
            'int' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $value,
            default => $value,
        };
    }

    /** Brings a stored value to the setting's type, or the default if it does not fit. */
    public function cast(mixed $value): bool|int|string
    {
        return match ($this->type) {
            'bool' => is_bool($value) ? $value : $this->default,
            'int' => is_int($value) ? $value : $this->default,
            default => is_string($value) ? $value : $this->default,
        };
    }
}
