<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Holidays, breaks, exam windows and events. Opening and closing dates are the terms' own. */
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->ulid('academic_year_id');
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();

            $table->unique(['tenant_id', 'academic_year_id', 'kind', 'title', 'starts_on'], 'calendar_events_unique');
            $table->index(['tenant_id', 'starts_on']);
            $table->foreign(['tenant_id', 'academic_year_id'])->references(['tenant_id', 'id'])->on('academic_years')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
