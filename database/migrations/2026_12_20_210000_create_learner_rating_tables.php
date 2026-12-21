<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Termly ratings and the class teacher's comment for each learner, and the school's comment bank. */
    public function up(): void
    {
        Schema::create('learner_ratings', function (Blueprint $table): void {
            $this->columns($table);
            $table->string('item_code', 40);
            $table->string('area', 12);
            $table->string('rating', 10);
            $table->string('framework_version', 40);
            $table->timestamps();

            $table->unique(['tenant_id', 'learner_id', 'term_id', 'item_code'], 'ratings_one_per_item');
        });

        Schema::create('learner_comments', function (Blueprint $table): void {
            $this->columns($table);
            $table->string('body', 1000);
            $table->timestamps();

            $table->unique(['tenant_id', 'learner_id', 'term_id'], 'comments_one_per_term');
        });

        Schema::create('comment_bank_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('text_en', 500)->nullable();
            $table->string('text_sw', 500)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_bank_entries');
        Schema::dropIfExists('learner_comments');
        Schema::dropIfExists('learner_ratings');
    }

    private function columns(Blueprint $table): void
    {
        $name = $table->getTable();
        $table->ulid('id')->primary();
        $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
        $table->ulid('learner_id');
        $table->ulid('term_id');
        $table->ulid('class_group_id');
        $table->ulid('entered_by_user_id')->nullable();

        $table->index(['tenant_id', 'class_group_id', 'term_id'], "{$name}_by_class");
        $table->foreign(['tenant_id', 'learner_id'], "{$name}_learner")->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
        $table->foreign(['tenant_id', 'term_id'], "{$name}_term")->references(['tenant_id', 'id'])->on('terms')->restrictOnDelete();
        $table->foreign(['tenant_id', 'class_group_id'], "{$name}_class")->references(['tenant_id', 'id'])->on('class_groups')->restrictOnDelete();
    }
};
