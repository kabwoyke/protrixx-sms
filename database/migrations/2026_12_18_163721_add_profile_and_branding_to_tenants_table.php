<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Expand only: every column is nullable or defaulted, so existing schools keep working and
     * fill the profile in through the onboarding wizard. Identifiers (UIC, KNEC, NEMIS) are
     * optional because a new school may not have been issued them yet.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('ownership', 10)->nullable()->after('suspended_at');
            $table->string('residence', 10)->nullable()->after('ownership');
            $table->json('levels')->nullable()->after('residence');
            $table->string('county', 40)->nullable()->after('levels');
            $table->string('sub_county', 80)->nullable()->after('county');
            $table->string('uic', 30)->nullable()->after('sub_county');
            $table->string('knec_code', 30)->nullable()->after('uic');
            $table->string('nemis_code', 30)->nullable()->after('knec_code');
            $table->string('accent_color', 7)->nullable()->after('nemis_code');
            $table->string('logo_path')->nullable()->after('accent_color');
            $table->string('motto', 120)->nullable()->after('logo_path');
            $table->string('postal_address', 120)->nullable()->after('motto');
            $table->string('contact_phone', 20)->nullable()->after('postal_address');
            $table->string('contact_email')->nullable()->after('contact_phone');
            $table->unsignedTinyInteger('onboarding_step')->default(1)->after('contact_email');
            $table->timestamp('onboarding_completed_at')->nullable()->after('onboarding_step');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['ownership', 'residence', 'levels', 'county', 'sub_county', 'uic', 'knec_code', 'nemis_code', 'accent_color', 'logo_path', 'motto', 'postal_address', 'contact_phone', 'contact_email', 'onboarding_step', 'onboarding_completed_at']);
        });
    }
};
