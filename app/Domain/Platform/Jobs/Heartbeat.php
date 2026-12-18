<?php

declare(strict_types=1);

namespace App\Domain\Platform\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Sample scheduled, queued job. Proves the scheduler, the queue worker and structured
 * logging work together. It handles no tenant or personal data.
 */
class Heartbeat implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Log::info('platform.heartbeat', ['queue' => $this->queue ?? 'default']);
    }
}
