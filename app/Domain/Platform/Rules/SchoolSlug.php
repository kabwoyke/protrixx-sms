<?php

declare(strict_types=1);

namespace App\Domain\Platform\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A school slug becomes a hostname label ({slug}.{central domain}), so it must be a valid,
 * lowercase DNS label and must not collide with a reserved name (www, api, admin, and so on).
 */
final class SchoolSlug implements ValidationRule
{
    public static function isValid(string $slug): bool
    {
        return preg_match('/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/D', $slug) === 1
            && ! str_contains($slug, '--')
            && ! in_array($slug, config('protrixx.reserved_slugs', []), true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('validation.school_slug')->translate();
        }
    }
}
