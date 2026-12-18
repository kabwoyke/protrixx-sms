<?php

declare(strict_types=1);

use App\Domain\Platform\Jobs\Heartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new Heartbeat)->hourly()->name('platform-heartbeat')->withoutOverlapping();
