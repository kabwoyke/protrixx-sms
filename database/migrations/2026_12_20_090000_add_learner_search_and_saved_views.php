<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Learner search: MySQL generates the name in the orders people type it, with prefix indexes
     * led by the school, and a FULLTEXT index for any order and middle names. Saved views keep one
     * person's list filters.
     */
    public function up(): void
    {
        Schema::table('learners', function (Blueprint $table): void {
            $table->string('full_name', 190)->storedAs("concat_ws(' ', first_name, middle_name, last_name)");
            $table->string('short_name', 130)->storedAs("concat(first_name, ' ', last_name)");
            $table->string('sort_name', 130)->storedAs("concat(last_name, ' ', first_name)");

            $table->index(['tenant_id', 'first_name']);
            $table->index(['tenant_id', 'middle_name']);
            $table->index(['tenant_id', 'short_name']);
            $table->index(['tenant_id', 'sort_name']);
            $table->fullText('full_name');
        });

        Schema::create('saved_views', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('context', 30);
            $table->string('name', 60);
            $table->json('filters');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'user_id', 'context', 'name'], 'saved_views_owner_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_views');

        Schema::table('learners', function (Blueprint $table): void {
            $table->dropFullText(['full_name']);
            $table->dropIndex(['tenant_id', 'first_name']);
            $table->dropIndex(['tenant_id', 'middle_name']);
            $table->dropIndex(['tenant_id', 'short_name']);
            $table->dropIndex(['tenant_id', 'sort_name']);
            $table->dropColumn(['full_name', 'short_name', 'sort_name']);
        });
    }
};
