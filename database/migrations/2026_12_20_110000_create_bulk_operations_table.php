<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Long work run in the background (rollover, import commit): who asked, what for and how it
     * ended. active_key allows one unfinished operation of a type per school (NULL once finished,
     * and NULLs do not collide).
     */
    public function up(): void
    {
        Schema::create('bulk_operations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('status', 20)->default('queued');
            $table->json('input');
            $table->json('result')->nullable();
            $table->string('error', 500)->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedTinyInteger('active_key')->nullable()->storedAs("case when status in ('queued', 'running') then 1 end");
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'type', 'active_key'], 'bulk_operations_one_active');
            $table->index(['tenant_id', 'type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_operations');
    }
};
