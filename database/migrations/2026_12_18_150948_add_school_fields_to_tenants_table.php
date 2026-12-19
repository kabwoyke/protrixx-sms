<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Expand only: adds the group link and lifecycle status. School profile and branding
     * columns arrive with the onboarding wizard.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignUlid('organization_id')->nullable()->after('id')->constrained('organizations')->restrictOnDelete();
            $table->string('status', 20)->default('active')->after('slug');
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropForeign(['organization_id']);
            $table->dropIndex(['status']);
            $table->dropColumn(['organization_id', 'status', 'suspended_at']);
        });
    }
};
