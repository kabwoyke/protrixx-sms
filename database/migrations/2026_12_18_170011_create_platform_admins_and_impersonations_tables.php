<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Protrixx staff who run the console. They are not school users and have their own table and
     * guard. Two-step verification is mandatory, so its columns live on the admin row; secret and
     * recovery codes are encrypted by the model.
     *
     * An impersonation is one support session as a school user: who, as whom, why, until when.
     * It is single-use (the link is consumed once) and always ends, by exit or by expiry.
     */
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->unsignedBigInteger('two_factor_last_step')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('disabled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('impersonations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignUlid('platform_admin_id')->constrained('platform_admins')->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 300);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('ended_by', 20)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'platform_admin_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonations');
        Schema::dropIfExists('platform_admins');
    }
};
