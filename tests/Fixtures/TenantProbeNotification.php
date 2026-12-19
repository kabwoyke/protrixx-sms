<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantAware;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TenantProbeNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use TenantAware;

    /** @var list<string|null> */
    public static array $seen = [];

    public function __construct()
    {
        $this->captureTenant();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['probe'];
    }

    public function toProbe(object $notifiable): void
    {
        self::$seen[] = Tenancy::current();
    }
}
