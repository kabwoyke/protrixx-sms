<?php

declare(strict_types=1);

namespace App\Support\Time;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The one place that turns stored time (UTC) into the time people see (Africa/Nairobi). Never
 * format a timestamp for display anywhere else.
 */
final class Clock
{
    public static function display(CarbonInterface $time): CarbonImmutable
    {
        return CarbonImmutable::instance($time)->setTimezone((string) config('protrixx.display_timezone'));
    }

    public static function format(CarbonInterface $time, string $format = 'D MMM YYYY, HH:mm'): string
    {
        return self::display($time)->isoFormat($format);
    }
}
