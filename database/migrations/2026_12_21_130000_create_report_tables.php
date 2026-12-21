<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Report cards. Each holds the whole content it prints, so it can be printed again the same
     * even after marks or schemes change. One per learner per class and term.
     */
    public function up(): void
    {
        Schema::create('report_runs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('class_group_id');
            $table->ulid('term_id');
            // The 8-4-4 exam reported; null for CBC.
            $table->ulid('exam_id')->nullable();
            $table->foreignUlid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'class_group_id', 'term_id']);
            $table->index(['tenant_id', 'term_id']);
            $table->index(['tenant_id', 'exam_id']);
            $table->foreign(['tenant_id', 'class_group_id'], 'report_runs_class')->references(['tenant_id', 'id'])->on('class_groups')->restrictOnDelete();
            $table->foreign(['tenant_id', 'term_id'], 'report_runs_term')->references(['tenant_id', 'id'])->on('terms')->restrictOnDelete();
            $table->foreign(['tenant_id', 'exam_id'], 'report_runs_exam')->references(['tenant_id', 'id'])->on('exams')->restrictOnDelete();
        });

        Schema::create('reports', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('report_run_id');
            $table->ulid('learner_id');
            $table->json('snapshot');
            $table->string('status', 10)->default('draft');
            $table->string('head_remark', 500)->nullable();
            $table->foreignUlid('signed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->string('signature_path', 191)->nullable();
            $table->string('stamp_path', 191)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('render_status', 10)->nullable();
            $table->string('file_path', 191)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'report_run_id', 'learner_id']);
            $table->index(['tenant_id', 'learner_id']);
            $table->foreign(['tenant_id', 'report_run_id'], 'reports_run')->references(['tenant_id', 'id'])->on('report_runs')->restrictOnDelete();
            $table->foreign(['tenant_id', 'learner_id'], 'reports_learner')->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('signature_path', 191)->nullable();
            $table->string('stamp_path', 191)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn(['signature_path', 'stamp_path']));
        Schema::dropIfExists('reports');
        Schema::dropIfExists('report_runs');
    }
};
