<?php

declare(strict_types=1);

use App\Domain\Platform\Jobs\Heartbeat;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;

it('schedules the heartbeat job hourly', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => str_contains((string) $event->description, 'platform-heartbeat'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('queues the heartbeat when the schedule runs', function (): void {
    Queue::fake();

    $this->artisan('schedule:test', ['--name' => 'platform-heartbeat'])->assertSuccessful();

    Queue::assertPushed(Heartbeat::class);
});

it('handles the heartbeat without error', function (): void {
    (new Heartbeat)->handle();

    expect(true)->toBeTrue();
});
