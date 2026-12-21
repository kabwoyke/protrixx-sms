<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History brought in from before the system: Std 1 to 8, KCPE and earlier Form results, kept
     * as they were recorded. Rows are never edited; a wrong file is rolled back and imported again.
     */
    public function up(): void
    {
        Schema::create('archive_batches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('original_name', 150);
            $table->unsignedInteger('total_rows');
            $table->foreignUlid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rolled_back_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
        });

        Schema::create('archive_results', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('archive_batch_id');
            $table->ulid('learner_id');
            $table->string('exam_type', 8);
            $table->unsignedSmallInteger('year');
            // Empty and 0 rather than null, so the unique key can see them.
            $table->string('level', 10)->default('');
            $table->unsignedTinyInteger('term')->default(0);
            $table->string('subject', 60);
            $table->string('score', 17)->nullable();
            $table->unsignedSmallInteger('out_of')->nullable();
            $table->string('grade', 5)->nullable();
            $table->string('points', 17)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'learner_id', 'exam_type', 'year', 'level', 'term', 'subject'], 'archive_results_once');
            $table->index(['tenant_id', 'archive_batch_id']);
            $table->foreign(['tenant_id', 'archive_batch_id'], 'archive_results_batch')->references(['tenant_id', 'id'])->on('archive_batches')->restrictOnDelete();
            $table->foreign(['tenant_id', 'learner_id'], 'archive_results_learner')->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER archive_results_block_update BEFORE UPDATE ON archive_results
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'archive_results is read-only: roll the import back instead'
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_results');
        Schema::dropIfExists('archive_batches');
    }
};
