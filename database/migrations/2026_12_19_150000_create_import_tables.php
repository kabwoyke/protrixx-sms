<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bulk imports. An upload is checked first (rows and their errors are kept, the rows
     * encrypted because they hold children's data), then committed, and can be rolled back while
     * nothing has been done with the learners it created. Row data is cleared once committed.
     * learner_id and guardian_id are deliberately not foreign keys: a rollback removes those rows.
     */
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('academic_year_id')->nullable();
            $table->string('original_name', 150);
            $table->string('status', 20)->default('checked');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->ulid('created_by_user_id')->nullable();
            $table->dateTime('imported_at')->nullable();
            $table->dateTime('rolled_back_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'created_at']);
            $table->foreign(['tenant_id', 'academic_year_id'], 'import_year_foreign')->references(['tenant_id', 'id'])->on('academic_years')->restrictOnDelete();
        });

        Schema::create('import_rows', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('import_batch_id');
            $table->unsignedInteger('row_number');
            $table->longText('data')->nullable();
            $table->json('errors')->nullable();
            $table->ulid('learner_id')->nullable();
            $table->ulid('guardian_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'import_batch_id', 'row_number']);
            $table->foreign(['tenant_id', 'import_batch_id'], 'import_rows_batch_foreign')->references(['tenant_id', 'id'])->on('import_batches')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
    }
};
