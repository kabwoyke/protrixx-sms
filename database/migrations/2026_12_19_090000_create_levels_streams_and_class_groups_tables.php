<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Levels (Grade 4, Form 2), streams (East, West) and the class a level and stream make in one
     * academic year. Levels are rows, not constants: a school can offer a subset and add legacy forms.
     */
    public function up(): void
    {
        Schema::create('levels', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 60);
            $table->string('band', 30);
            $table->unsignedSmallInteger('position');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'position']);
        });

        Schema::create('streams', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('name', 40);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('class_groups', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('academic_year_id');
            $table->ulid('level_id');
            $table->ulid('stream_id')->nullable();
            $table->string('stream_key', 26)->storedAs("coalesce(stream_id, '')");
            $table->ulid('class_teacher_membership_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'academic_year_id', 'level_id', 'stream_key'], 'class_groups_unique_per_year');
            $table->foreign(['tenant_id', 'academic_year_id'])->references(['tenant_id', 'id'])->on('academic_years')->restrictOnDelete();
            $table->foreign(['tenant_id', 'level_id'])->references(['tenant_id', 'id'])->on('levels')->restrictOnDelete();
            $table->foreign(['tenant_id', 'stream_id'])->references(['tenant_id', 'id'])->on('streams')->restrictOnDelete();
            $table->foreign(['tenant_id', 'class_teacher_membership_id'])->references(['tenant_id', 'id'])->on('school_memberships')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_groups');
        Schema::dropIfExists('streams');
        Schema::dropIfExists('levels');
    }
};
