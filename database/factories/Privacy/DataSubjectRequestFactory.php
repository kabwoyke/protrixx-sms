<?php

declare(strict_types=1);

namespace Database\Factories\Privacy;

use App\Domain\Learners\Models\Learner;
use App\Domain\Privacy\Models\DataSubjectRequest;
use App\Domain\Privacy\RequestType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataSubjectRequest>
 */
class DataSubjectRequestFactory extends Factory
{
    protected $model = DataSubjectRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'type' => RequestType::Export, 'received_on' => '2026-12-01'];
    }
}
