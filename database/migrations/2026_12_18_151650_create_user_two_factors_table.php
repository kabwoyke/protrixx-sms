<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TOTP secret and recovery codes for a user. Both are encrypted at rest; recovery codes are
     * stored as hashes inside the encrypted blob. Global, like the user.
     */
    public function up(): void
    {
        Schema::create('user_two_factors', function (Blueprint $table): void {
            $table->foreignUlid('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->text('secret');
            $table->text('recovery_codes');
            $table->timestamp('confirmed_at')->nullable();
            // Last accepted time step, so one code cannot be used twice (replay protection).
            $table->unsignedBigInteger('last_used_step')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_two_factors');
    }
};
