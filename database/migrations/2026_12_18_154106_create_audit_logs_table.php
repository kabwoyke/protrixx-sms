<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit trail (ADR-0010). Two MySQL triggers refuse every UPDATE and DELETE, so
     * even a bug or a hand-typed query cannot rewrite history. Corrections are new rows.
     *
     * tenant_id is nullable on purpose: actions by Protrixx staff that belong to no school (for
     * example signing in to the console) have none. It is not a foreign key, so a school's trail
     * is kept even if the school record were ever removed.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulid('tenant_id')->nullable();
            $table->string('actor_type', 16);
            $table->string('actor_id', 26)->nullable();
            // Set while a Protrixx admin is impersonating: the real person behind the action.
            $table->string('impersonator_id', 26)->nullable();
            $table->string('action', 64);
            $table->string('entity_type', 64)->nullable();
            $table->string('entity_id', 26)->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at', 6);

            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'action', 'created_at']);
            $table->index(['tenant_id', 'entity_type', 'entity_id']);
            $table->index(['tenant_id', 'actor_id', 'created_at']);
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER audit_logs_block_update BEFORE UPDATE ON audit_logs
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only: updates are not allowed'
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER audit_logs_block_delete BEFORE DELETE ON audit_logs
            FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs is append-only: deletes are not allowed'
        SQL);
    }

    /**
     * Dev only: dropping the table drops its triggers. A real environment must never run this.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
