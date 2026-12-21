<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Which batches of new abilities a school has already been given. */
    public function up(): void
    {
        Schema::create('role_ability_updates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('batch', 60);
            $table->timestamps();

            $table->unique(['tenant_id', 'batch']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_ability_updates');
    }
};
