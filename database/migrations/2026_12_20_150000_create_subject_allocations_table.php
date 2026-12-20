<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which subjects a class takes, who teaches each and how many lessons a week. The academic
     * year is the class's. Allocations sharing a block name are option groups taught at the same
     * time to different learners of the class.
     */
    public function up(): void
    {
        Schema::create('subject_allocations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('class_group_id');
            $table->ulid('subject_id');
            $table->ulid('teacher_membership_id')->nullable();
            $table->unsignedTinyInteger('lessons_per_week');
            $table->string('block', 40)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'class_group_id', 'subject_id'], 'subject_allocations_unique');
            $table->index(['tenant_id', 'teacher_membership_id']);
            $table->foreign(['tenant_id', 'class_group_id'])->references(['tenant_id', 'id'])->on('class_groups')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'subject_id'])->references(['tenant_id', 'id'])->on('subjects')->restrictOnDelete();
            $table->foreign(['tenant_id', 'teacher_membership_id'], 'subject_allocations_teacher')->references(['tenant_id', 'id'])->on('school_memberships')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_allocations');
    }
};
