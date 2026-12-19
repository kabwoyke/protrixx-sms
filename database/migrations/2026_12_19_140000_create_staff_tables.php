<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Employment records, one profile per school membership. The person's name and sign-in details
     * stay on the global account. Subjects are free text until the academic structure exists
     * (Phase 3). No pay information: payroll is not part of this phase.
     */
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('school_membership_id');
            $table->string('tsc_no', 20)->nullable();
            $table->string('employment_type', 10);
            $table->string('job_title', 80)->nullable();
            $table->date('joined_on')->nullable();
            $table->json('subjects')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'school_membership_id']);
            $table->unique(['tenant_id', 'tsc_no']);
            $table->foreign(['tenant_id', 'school_membership_id'], 'staff_membership_foreign')->references(['tenant_id', 'id'])->on('school_memberships')->restrictOnDelete();
        });

        Schema::create('staff_qualifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('staff_profile_id');
            $table->string('title', 120);
            $table->string('institution', 120)->nullable();
            $table->unsignedSmallInteger('year_obtained')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'staff_profile_id'], 'qualification_profile_foreign')->references(['tenant_id', 'id'])->on('staff_profiles')->cascadeOnDelete();
        });

        Schema::create('staff_contracts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('staff_profile_id');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('note', 200)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'staff_profile_id'], 'contract_profile_foreign')->references(['tenant_id', 'id'])->on('staff_profiles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_contracts');
        Schema::dropIfExists('staff_qualifications');
        Schema::dropIfExists('staff_profiles');
    }
};
