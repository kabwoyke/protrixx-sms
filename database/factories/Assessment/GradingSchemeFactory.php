<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\GradingScheme;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A draft on synthetic bands (test data only, not a Kenyan scale).
 *
 * @extends Factory<GradingScheme>
 */
class GradingSchemeFactory extends Factory
{
    protected $model = GradingScheme::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $family = (string) Str::ulid();
        $band = fn (string $code, string $min, string $max, string $points): array => ['code' => $code, 'label' => $code, 'min' => $min, 'max' => $max, 'points' => $points];

        return [
            'family_id' => $family,
            'version' => 1,
            'name' => 'Synthetic scheme',
            'template_id' => 'cbc-4-level',
            'definition' => [
                'id' => strtolower($family),
                'version' => 1,
                'name' => 'Synthetic scheme',
                'status' => 'draft',
                'scale' => ['type' => 'marks', 'min' => '0', 'max' => '100'],
                'rounding' => ['mode' => 'half_up', 'decimals' => 0],
                'bands' => [$band('LOW', '0', '49', '1'), $band('HIGH', '50', '100', '2')],
            ],
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()]);
    }
}
