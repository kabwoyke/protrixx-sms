<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each learner's mark or level, the append-only record of submit, lock and unlock, and the keys
     * of changes already applied, so a phone that sends twice changes nothing.
     */
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table): void {
            $table->string('status', 12)->default('draft')->after('out_of');
            $table->ulid('submitted_by_user_id')->nullable()->after('status');
        });

        Schema::create('assessment_results', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('assessment_id');
            $table->ulid('learner_id');
            // Decimals are kept as exact text, never floats. `score` is what was typed.
            $table->string('score', 17)->nullable();
            $table->string('percent', 17)->nullable();
            $table->string('level', 20)->nullable();
            $table->string('points', 17)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->unsignedInteger('revision');
            // The value another edit replaced without having seen it, until someone settles it.
            $table->json('conflict')->nullable();
            $table->ulid('entered_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'assessment_id', 'learner_id'], 'assessment_results_one_per_learner');
            $table->index(['tenant_id', 'learner_id']);
            $table->foreign(['tenant_id', 'assessment_id'], 'results_assessment')->references(['tenant_id', 'id'])->on('assessments')->restrictOnDelete();
            $table->foreign(['tenant_id', 'learner_id'], 'results_learner')->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        });

        Schema::create('assessment_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('assessment_id');
            $table->string('action', 12);
            $table->string('reason', 255)->nullable();
            $table->ulid('user_id')->nullable();
            $table->timestamp('created_at', 6);

            $table->index(['tenant_id', 'assessment_id', 'created_at']);
            $table->foreign(['tenant_id', 'assessment_id'], 'events_assessment')->references(['tenant_id', 'id'])->on('assessments')->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER assessment_events_block_update BEFORE UPDATE ON assessment_events
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'assessment_events is append-only: updates are not allowed'
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER assessment_events_block_delete BEFORE DELETE ON assessment_events
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'assessment_events is append-only: deletes are not allowed'
        SQL);

        Schema::create('sync_operations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('user_id');
            $table->string('idempotency_key', 64);
            $table->char('payload_hash', 64);
            $table->string('status', 12);
            $table->timestamps();

            $table->unique(['tenant_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_operations');
        Schema::dropIfExists('assessment_events');
        Schema::dropIfExists('assessment_results');
        Schema::table('assessments', fn (Blueprint $table) => $table->dropColumn(['status', 'submitted_by_user_id']));
    }
};
