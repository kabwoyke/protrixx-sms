<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which senior pathways a school offers, the combinations it runs, and what each learner chose.
     * A choice is never edited: a change ends it and starts a new one, so the history is the table.
     */
    public function up(): void
    {
        Schema::create('offered_pathways', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('pathway', 30);
            $table->timestamps();

            $table->unique(['tenant_id', 'pathway']);
        });

        Schema::create('subject_combinations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('pathway', 30);
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('combination_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('subject_combination_id');
            $table->ulid('subject_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'subject_combination_id', 'subject_id'], 'combination_subjects_unique');
            $table->foreign(['tenant_id', 'subject_combination_id'], 'combination_subjects_combination')->references(['tenant_id', 'id'])->on('subject_combinations')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'subject_id'])->references(['tenant_id', 'id'])->on('subjects')->restrictOnDelete();
        });

        Schema::create('subject_selections', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('band', 30);
            $table->ulid('subject_combination_id')->nullable();
            $table->date('chosen_on');
            $table->date('ended_on')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignUlid('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('current_key')->nullable()->storedAs('case when ended_on is null then 1 end');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id', 'current_key'], 'subject_selections_one_current');
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'subject_combination_id'], 'subject_selections_combination')->references(['tenant_id', 'id'])->on('subject_combinations')->restrictOnDelete();
        });

        Schema::create('selection_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('subject_selection_id');
            $table->ulid('subject_id');
            $table->timestamps();

            $table->unique(['tenant_id', 'subject_selection_id', 'subject_id'], 'selection_subjects_unique');
            $table->index(['tenant_id', 'subject_id']);
            $table->foreign(['tenant_id', 'subject_selection_id'], 'selection_subjects_selection')->references(['tenant_id', 'id'])->on('subject_selections')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'subject_id'])->references(['tenant_id', 'id'])->on('subjects')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('selection_subjects');
        Schema::dropIfExists('subject_selections');
        Schema::dropIfExists('combination_subjects');
        Schema::dropIfExists('subject_combinations');
        Schema::dropIfExists('offered_pathways');
    }
};
