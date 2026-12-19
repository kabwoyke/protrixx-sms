<?php

declare(strict_types=1);

namespace App\Domain\Classes;

/** The outcome of one lifecycle operation: how many changed, and why each other one did not. */
final readonly class LifecycleResult
{
    /**
     * @param  array<string, string>  $skipped  learner id => reason key under ui.lifecycle.skipped
     */
    public function __construct(public string $batchId, public int $done, public array $skipped) {}
}
