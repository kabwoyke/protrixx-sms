<?php

declare(strict_types=1);

namespace App\Domain\Classes;

/** What can happen to a learner after admission. */
enum LifecycleAction: string
{
    case Enrol = 'enrol';
    case Promote = 'promote';
    case Repeat = 'repeat';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case Withdraw = 'withdraw';
    case Graduate = 'graduate';

    /** Whether a destination class must be chosen. A returning learner may be placed later. */
    public function needsClass(): bool
    {
        return in_array($this, [self::Enrol, self::Promote, self::Repeat], true);
    }

    public function takesClass(): bool
    {
        return $this->needsClass() || $this === self::TransferIn;
    }

    /** The learner status (and closing enrolment status) a departure leaves behind. */
    public function leavingStatus(): ?string
    {
        return match ($this) {
            self::TransferOut => 'transferred',
            self::Withdraw => 'withdrawn',
            self::Graduate => 'graduated',
            default => null,
        };
    }
}
