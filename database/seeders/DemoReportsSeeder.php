<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Settings\Actions\SetTenantSetting;
use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Example report settings for the demo schools, so report cards can be tried. The numbers are made up. */
class DemoReportsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('The demo data is for local development and tests only; refusing to run in '.app()->environment().'.');
        }

        foreach (['demo-primary', 'demo-secondary'] as $slug) {
            Tenancy::run(DemoSchoolsSeeder::tenantId($slug), function (): void {
                if (app(TenantSettings::class)->get(SettingCatalogue::REPORT_CBC_WEIGHTS) !== '') {
                    return;
                }
                app(SetTenantSetting::class)->handle(SettingCatalogue::REPORT_CBC_WEIGHTS, 'mid_term:40,end_term:60');
                app(SetTenantSetting::class)->handle(SettingCatalogue::AT_RISK_PERCENT, 40);
            });
        }
    }
}
