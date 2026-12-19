<?php

declare(strict_types=1);

namespace Database\Factories\Platform;

use App\Domain\Platform\Models\Impersonation;
use App\Domain\Platform\Models\PlatformAdmin;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Impersonation>
 */
class ImpersonationFactory extends Factory
{
    protected $model = Impersonation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'platform_admin_id' => PlatformAdmin::factory(),
            'user_id' => User::factory(),
            'reason' => 'Support ticket: cannot see report cards',
            'token_hash' => Impersonation::hashToken(bin2hex(random_bytes(20))),
            'expires_at' => now()->addMinutes(30),
        ];
    }
}
