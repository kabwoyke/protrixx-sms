<?php

declare(strict_types=1);

namespace Database\Factories\Assessment;

use App\Domain\Assessment\Models\CommentBankEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommentBankEntry>
 */
class CommentBankEntryFactory extends Factory
{
    protected $model = CommentBankEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['text_en' => 'Test sentence.', 'text_sw' => 'Sentensi ya majaribio.'];
    }
}
