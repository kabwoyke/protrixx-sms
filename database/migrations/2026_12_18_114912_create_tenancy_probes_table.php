<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 0 isolation harness: the one sample tenant-owned table. Remove it (with its model,
     * factory and tests' sample usage) in Phase 1, once the first real tenant table exists.
     */
    public function up(): void
    {
        Schema::create('tenancy_probes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('title');
            $table->timestamps();

            // Tenant-leading keys. (tenant_id, id) also allows composite foreign keys from child tables.
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenancy_probes');
    }
};
