<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The curriculum catalogue: reference data, the same for every school and written only by
     * `curriculum:load`. Entries that disappear from the source files are retired, never deleted,
     * because schools and later assessments point at them.
     */
    public function up(): void
    {
        Schema::create('catalogue_subjects', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('curriculum', 10);
            $table->string('band', 30);
            $table->string('code', 40);
            $table->string('name', 120);
            $table->string('subject_group', 60)->nullable();
            $table->string('pathway', 30)->nullable();
            $table->string('version', 40);
            $table->string('source', 200);
            $table->boolean('is_stub')->default(false);
            $table->dateTime('retired_at')->nullable();
            $table->timestamps();

            $table->unique(['curriculum', 'band', 'code']);
        });

        Schema::create('catalogue_strands', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('subject_id')->constrained('catalogue_subjects')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 200);
            $table->unsignedSmallInteger('position');
            $table->dateTime('retired_at')->nullable();
            $table->timestamps();

            $table->unique(['subject_id', 'code']);
        });

        Schema::create('catalogue_sub_strands', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('strand_id')->constrained('catalogue_strands')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 200);
            $table->unsignedSmallInteger('position');
            $table->dateTime('retired_at')->nullable();
            $table->timestamps();

            $table->unique(['strand_id', 'code']);
        });

        Schema::create('catalogue_outcomes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('sub_strand_id')->constrained('catalogue_sub_strands')->restrictOnDelete();
            $table->string('code', 40);
            $table->text('statement');
            $table->unsignedSmallInteger('position');
            $table->dateTime('retired_at')->nullable();
            $table->timestamps();

            $table->unique(['sub_strand_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogue_outcomes');
        Schema::dropIfExists('catalogue_sub_strands');
        Schema::dropIfExists('catalogue_strands');
        Schema::dropIfExists('catalogue_subjects');
    }
};
