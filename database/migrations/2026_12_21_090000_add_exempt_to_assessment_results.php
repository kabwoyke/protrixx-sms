<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Exempt is neither a mark of zero nor an absence: the learner was never due to sit it. */
    public function up(): void
    {
        Schema::table('assessment_results', fn (Blueprint $table) => $table->boolean('is_exempt')->default(false)->after('is_absent'));
    }

    public function down(): void
    {
        Schema::table('assessment_results', fn (Blueprint $table) => $table->dropColumn('is_exempt'));
    }
};
