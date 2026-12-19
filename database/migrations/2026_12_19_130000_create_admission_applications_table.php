<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A request to join the school: applied, optionally interviewed or placed, then admitted or
     * declined. Admitting creates the learner and links it here. Pathway and subject combination
     * are asked for Grade 10 intake only.
     */
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('academic_year_id');
            $table->ulid('level_id');
            $table->string('first_name', 60);
            $table->string('middle_name', 60)->nullable();
            $table->string('last_name', 60);
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('previous_school', 120)->nullable();
            $table->string('guardian_name', 120);
            $table->string('guardian_phone', 20);
            $table->string('guardian_email', 120)->nullable();
            $table->string('relationship', 30);
            $table->string('preferred_language', 5)->default('en');
            $table->string('pathway', 30)->nullable();
            $table->string('subject_combination', 120)->nullable();
            $table->string('status', 20)->default('applied');
            $table->date('applied_on');
            $table->date('interview_on')->nullable();
            $table->string('interview_notes', 500)->nullable();
            $table->date('decided_on')->nullable();
            $table->string('decision_note', 200)->nullable();
            $table->ulid('learner_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id']);
            $table->index(['tenant_id', 'status', 'applied_on']);
            $table->foreign(['tenant_id', 'academic_year_id'], 'admissions_year_foreign')->references(['tenant_id', 'id'])->on('academic_years')->restrictOnDelete();
            $table->foreign(['tenant_id', 'level_id'], 'admissions_level_foreign')->references(['tenant_id', 'id'])->on('levels')->restrictOnDelete();
            $table->foreign(['tenant_id', 'learner_id'], 'admissions_learner_foreign')->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
