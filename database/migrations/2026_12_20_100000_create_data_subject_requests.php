<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data-subject requests (export, restrict, correct, erase) and the restriction flag.
     * learner_id is deliberately not a foreign key: the record that an erasure was carried out
     * has to outlive the learner it names.
     */
    public function up(): void
    {
        Schema::create('data_subject_requests', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('type', 20);
            $table->string('status', 20)->default('open');
            $table->text('requested_by')->nullable();
            $table->text('note')->nullable();
            $table->date('received_on');
            $table->dateTime('closed_at')->nullable();
            $table->ulid('handled_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'status', 'received_on']);
            $table->index(['tenant_id', 'learner_id']);
        });

        Schema::table('learners', function (Blueprint $table): void {
            $table->dateTime('processing_restricted_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('learners', function (Blueprint $table): void {
            $table->dropColumn('processing_restricted_at');
        });
        Schema::dropIfExists('data_subject_requests');
    }
};
