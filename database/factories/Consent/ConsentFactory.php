<?php

declare(strict_types=1);

namespace Database\Factories\Consent;

use App\Domain\Consent\ConsentPurpose;
use App\Domain\Consent\Models\Consent;
use App\Domain\Learners\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consent>
 */
class ConsentFactory extends Factory
{
    protected $model = Consent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'purpose' => ConsentPurpose::Photo, 'guardian_id' => null, 'given_on' => '2027-01-10'];
    }
}
