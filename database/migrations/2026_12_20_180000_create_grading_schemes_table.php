<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each school's versions of the grading schemes. A draft may change; once published a version
     * is frozen, by the model and by these triggers, so whatever pinned it reads the same for good.
     */
    public function up(): void
    {
        Schema::create('grading_schemes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('family_id');
            $table->unsignedSmallInteger('version');
            $table->string('name', 120);
            $table->string('template_id', 60);
            $table->json('definition');
            $table->timestamp('published_at', 6)->nullable();
            $table->ulid('published_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'family_id', 'version']);
        });

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER grading_schemes_block_update BEFORE UPDATE ON grading_schemes
            FOR EACH ROW
            BEGIN
                IF OLD.published_at IS NOT NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a published grading scheme cannot be changed';
                END IF;
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER grading_schemes_block_delete BEFORE DELETE ON grading_schemes
            FOR EACH ROW
            BEGIN
                IF OLD.published_at IS NOT NULL THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'a published grading scheme cannot be deleted';
                END IF;
            END
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_schemes');
    }
};
