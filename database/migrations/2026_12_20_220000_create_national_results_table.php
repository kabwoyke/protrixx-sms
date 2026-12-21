<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** KPSEA and KJSEA results as the result slip states them. Nothing here is calculated. */
    public function up(): void
    {
        Schema::create('national_results', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('exam', 8);
            $table->unsignedSmallInteger('year');
            $table->string('subject', 120);
            $table->string('level', 10)->nullable();
            // A percentage, kept as exact text.
            $table->string('score', 17)->nullable();
            $table->ulid('entered_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'learner_id', 'exam', 'year', 'subject'], 'national_results_one_per_subject');
            $table->index(['tenant_id', 'exam', 'year']);
            $table->foreign(['tenant_id', 'learner_id'], 'national_results_learner')->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('national_results');
    }
};
