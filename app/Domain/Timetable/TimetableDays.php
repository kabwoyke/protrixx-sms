<?php

declare(strict_types=1);

namespace App\Domain\Timetable;

use App\Domain\Settings\SettingCatalogue;
use App\Domain\Settings\TenantSettings;

/** The days of the week the school teaches, 1 being Monday. */
final class TimetableDays
{
    public function __construct(private readonly TenantSettings $settings) {}

    /** @return list<int> */
    public function all(): array
    {
        return range(1, (int) $this->settings->get(SettingCatalogue::TIMETABLE_DAYS));
    }
}
