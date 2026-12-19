<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Learners, their guardians, documents, restricted medical notes, class enrolment and the
     * admission-number counter. Identifiers (UPI, KNEC, birth certificate) are optional until
     * issued; when present they are unique within a school (NULLs do not collide in MySQL).
     */
    public function up(): void
    {
        Schema::create('learners', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('admission_no', 40);
            $table->string('first_name', 60);
            $table->string('middle_name', 60)->nullable();
            $table->string('last_name', 60);
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->string('upi', 30)->nullable();
            $table->string('knec_assessment_no', 30)->nullable();
            $table->string('birth_certificate_no', 30)->nullable();
            $table->string('county', 40)->nullable();
            $table->json('special_needs')->nullable();
            $table->string('previous_school', 120)->nullable();
            $table->date('admitted_on')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'admission_no']);
            $table->unique(['tenant_id', 'upi']);
            $table->unique(['tenant_id', 'knec_assessment_no']);
            $table->unique(['tenant_id', 'birth_certificate_no']);
            $table->index(['tenant_id', 'last_name', 'first_name']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('learner_medical_notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->text('alerts');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->cascadeOnDelete();
        });

        Schema::create('guardians', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('preferred_language', 5)->default('en');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'phone']);
            $table->index(['tenant_id', 'name']);
        });

        Schema::create('learner_guardian', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->ulid('guardian_id');
            $table->string('relationship', 30);
            $table->boolean('is_primary_payer')->default(false);
            $table->boolean('is_emergency_contact')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id', 'guardian_id']);
            $table->index(['tenant_id', 'guardian_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'guardian_id'])->references(['tenant_id', 'id'])->on('guardians')->cascadeOnDelete();
        });

        Schema::create('learner_documents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('type', 30);
            $table->string('original_name', 150);
            $table->string('path', 255);
            $table->string('mime', 60);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'learner_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->cascadeOnDelete();
        });

        Schema::create('enrolments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->ulid('class_group_id');
            $table->ulid('academic_year_id');
            $table->string('status', 20)->default('active');
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id', 'academic_year_id']);
            $table->index(['tenant_id', 'class_group_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
            $table->foreign(['tenant_id', 'class_group_id'])->references(['tenant_id', 'id'])->on('class_groups')->restrictOnDelete();
            $table->foreign(['tenant_id', 'academic_year_id'])->references(['tenant_id', 'id'])->on('academic_years')->restrictOnDelete();
        });

        Schema::create('admission_counters', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('scope', 20);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_counters');
        Schema::dropIfExists('enrolments');
        Schema::dropIfExists('learner_documents');
        Schema::dropIfExists('learner_guardian');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('learner_medical_notes');
        Schema::dropIfExists('learners');
    }
};
