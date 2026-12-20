<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rooms, each term's periods, and the lessons placed in them. The unique keys are the last
     * defence against clashes: a teacher or a room once per slot, and a class once unless the
     * lessons are option groups (virtual slot_key: stored columns may not sit on a cascading key).
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('name', 60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('periods', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('term_id');
            $table->string('name', 40);
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_break')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'term_id', 'starts_at']);
            $table->foreign(['tenant_id', 'term_id'])->references(['tenant_id', 'id'])->on('terms')->cascadeOnDelete();
        });

        Schema::create('timetable_lessons', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('term_id');
            $table->unsignedTinyInteger('day');
            $table->ulid('period_id');
            $table->ulid('allocation_id');
            $table->ulid('class_group_id');
            $table->ulid('teacher_membership_id')->nullable();
            $table->ulid('room_id')->nullable();
            $table->string('block', 40)->nullable();
            $table->string('slot_key', 26)->virtualAs("case when block is null then '' else allocation_id end");
            $table->timestamps();

            $table->unique(['tenant_id', 'term_id', 'day', 'period_id', 'teacher_membership_id'], 'lessons_teacher_clash');
            $table->unique(['tenant_id', 'term_id', 'day', 'period_id', 'room_id'], 'lessons_room_clash');
            $table->unique(['tenant_id', 'term_id', 'day', 'period_id', 'class_group_id', 'slot_key'], 'lessons_class_clash');
            $table->index(['tenant_id', 'allocation_id']);
            $table->foreign(['tenant_id', 'term_id'])->references(['tenant_id', 'id'])->on('terms')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'period_id'])->references(['tenant_id', 'id'])->on('periods')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'allocation_id'])->references(['tenant_id', 'id'])->on('subject_allocations')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'class_group_id'])->references(['tenant_id', 'id'])->on('class_groups')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'teacher_membership_id'], 'lessons_teacher')->references(['tenant_id', 'id'])->on('school_memberships')->restrictOnDelete();
            $table->foreign(['tenant_id', 'room_id'])->references(['tenant_id', 'id'])->on('rooms')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_lessons');
        Schema::dropIfExists('periods');
        Schema::dropIfExists('rooms');
    }
};
