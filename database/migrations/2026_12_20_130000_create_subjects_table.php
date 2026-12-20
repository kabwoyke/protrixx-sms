<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What one school teaches: subjects taken from the shared catalogue and its own. Allocations,
     * selections and timetables point here, never at the catalogue.
     */
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('curriculum', 10);
            $table->string('band', 30);
            $table->string('name', 120);
            $table->foreignUlid('catalogue_subject_id')->nullable()->constrained('catalogue_subjects')->restrictOnDelete();
            $table->string('subject_group', 60)->nullable();
            $table->string('pathway', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'curriculum', 'band', 'name']);
            $table->unique(['tenant_id', 'catalogue_subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
