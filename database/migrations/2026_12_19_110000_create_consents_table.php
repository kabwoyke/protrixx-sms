<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The consent register and the learner photo. Every grant is its own row and withdrawal only
     * closes it, so the history of who agreed to what survives. At most one consent per learner and
     * purpose can be open (active_key is NULL once withdrawn, and NULLs do not collide). A NULL
     * guardian means an adult learner agreed for themselves.
     */
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('learner_id');
            $table->string('purpose', 20);
            $table->ulid('guardian_id')->nullable();
            $table->date('given_on');
            $table->ulid('recorded_by_user_id')->nullable();
            $table->dateTime('withdrawn_at')->nullable();
            $table->ulid('withdrawn_by_user_id')->nullable();
            $table->unsignedTinyInteger('active_key')->nullable()->storedAs('case when withdrawn_at is null then 1 end');
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'learner_id', 'purpose', 'active_key'], 'consents_one_active');
            $table->index(['tenant_id', 'guardian_id']);
            $table->foreign(['tenant_id', 'learner_id'])->references(['tenant_id', 'id'])->on('learners')->restrictOnDelete();
            $table->foreign(['tenant_id', 'guardian_id'])->references(['tenant_id', 'id'])->on('guardians')->restrictOnDelete();
        });

        Schema::table('learners', function (Blueprint $table): void {
            $table->string('photo_path', 255)->nullable()->after('previous_school');
        });
    }

    public function down(): void
    {
        Schema::table('learners', function (Blueprint $table): void {
            $table->dropColumn('photo_path');
        });
        Schema::dropIfExists('consents');
    }
};
