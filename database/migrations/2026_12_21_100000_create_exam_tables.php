<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 8-4-4 exams. An exam belongs to a form and a term; each of its subjects says which papers
     * make the subject score, and every paper is an ordinary assessment per class, so marks are
     * entered on the same grid. A combined exam has no papers: it weights other exams.
     */
    public function up(): void
    {
        Schema::table('subjects', fn (Blueprint $table) => $table->string('exam_role', 20)->nullable()->after('pathway'));

        Schema::create('exams', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('term_id');
            $table->ulid('level_id');
            $table->string('kind', 12);
            $table->string('name', 80);
            // Holds the mean grade rule. Each subject has its own scheme for its boundaries.
            $table->ulid('grading_scheme_id');
            $table->json('components')->nullable();
            $table->foreignUlid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'term_id', 'level_id', 'name'], 'exams_name_unique');
            $table->index(['tenant_id', 'level_id']);
            $table->foreign(['tenant_id', 'term_id'])->references(['tenant_id', 'id'])->on('terms')->restrictOnDelete();
            $table->foreign(['tenant_id', 'level_id'])->references(['tenant_id', 'id'])->on('levels')->restrictOnDelete();
            $table->foreign(['tenant_id', 'grading_scheme_id'], 'exams_scheme')->references(['tenant_id', 'id'])->on('grading_schemes')->restrictOnDelete();
        });

        Schema::create('exam_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('exam_id');
            $table->ulid('subject_id');
            $table->ulid('grading_scheme_id');
            $table->string('method', 10);
            $table->json('papers');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'exam_id', 'subject_id'], 'exam_subjects_one_each');
            $table->foreign(['tenant_id', 'exam_id'])->references(['tenant_id', 'id'])->on('exams')->restrictOnDelete();
            $table->foreign(['tenant_id', 'subject_id'])->references(['tenant_id', 'id'])->on('subjects')->restrictOnDelete();
            $table->foreign(['tenant_id', 'grading_scheme_id'], 'exam_subjects_scheme')->references(['tenant_id', 'id'])->on('grading_schemes')->restrictOnDelete();
        });

        Schema::table('assessments', function (Blueprint $table): void {
            $table->ulid('exam_id')->nullable()->after('grading_scheme_id');
            $table->unsignedTinyInteger('paper_number')->nullable()->after('exam_id');

            $table->unique(['tenant_id', 'exam_id', 'allocation_id', 'paper_number'], 'assessments_one_per_paper');
            $table->foreign(['tenant_id', 'exam_id'], 'assessments_exam')->references(['tenant_id', 'id'])->on('exams')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropForeign('assessments_exam');
            $table->dropUnique('assessments_one_per_paper');
            $table->dropColumn(['exam_id', 'paper_number']);
        });
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        Schema::table('subjects', fn (Blueprint $table) => $table->dropColumn('exam_role'));
    }
};
