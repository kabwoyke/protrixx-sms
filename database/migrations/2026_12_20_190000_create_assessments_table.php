<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One piece of assessment for one class in one subject in one term. It pins the grading
     * scheme version it is marked against.
     */
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('term_id');
            $table->ulid('allocation_id');
            $table->ulid('grading_scheme_id');
            $table->foreignUlid('sub_strand_id')->nullable()->constrained('catalogue_sub_strands')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('title', 120);
            $table->unsignedSmallInteger('out_of')->nullable();
            $table->foreignUlid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'term_id', 'allocation_id', 'title'], 'assessments_title_unique');
            $table->index(['tenant_id', 'allocation_id']);
            $table->foreign(['tenant_id', 'term_id'])->references(['tenant_id', 'id'])->on('terms')->restrictOnDelete();
            $table->foreign(['tenant_id', 'allocation_id'])->references(['tenant_id', 'id'])->on('subject_allocations')->restrictOnDelete();
            $table->foreign(['tenant_id', 'grading_scheme_id'], 'assessments_scheme')->references(['tenant_id', 'id'])->on('grading_schemes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
