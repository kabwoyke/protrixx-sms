<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What happened to each learner and when: enrolled, moved, promoted, repeated, left, returned.
     * Append-only, like the audit trail. The one exception is data-subject erasure, which must be
     * able to remove a learner's rows and says so by setting @protrixx_erasure on its connection.
     * batch_id ties the rows written by one bulk operation together.
     */
    public function up(): void
    {
        Schema::create('learner_status_history', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('action', 20);
            $table->ulid('from_class_group_id')->nullable();
            $table->ulid('to_class_group_id')->nullable();
            $table->date('effective_on');
            $table->string('note', 200)->nullable();
            $table->ulid('batch_id');
            $table->ulid('recorded_by_user_id')->nullable();
            $table->timestamp('created_at', 6);

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'learner_id', 'created_at']);
            $table->index(['tenant_id', 'batch_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
            $table->foreign(['tenant_id', 'from_class_group_id'], 'history_from_class_foreign')->references(['tenant_id', 'id'])->on('class_groups')->restrictOnDelete();
            $table->foreign(['tenant_id', 'to_class_group_id'], 'history_to_class_foreign')->references(['tenant_id', 'id'])->on('class_groups')->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER learner_status_history_block_update BEFORE UPDATE ON learner_status_history
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'learner_status_history is append-only: updates are not allowed'
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER learner_status_history_block_delete BEFORE DELETE ON learner_status_history
            FOR EACH ROW
            BEGIN
                IF COALESCE(@protrixx_erasure, 0) <> 1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'learner_status_history is append-only: deletes are not allowed';
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_status_history');
    }
};
