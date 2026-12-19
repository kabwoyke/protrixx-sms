<?php

declare(strict_types=1);

namespace App\Domain\Staff\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent at once, not queued: the link holds a single-use token that should not sit in a jobs table. */
final class StaffInvitation extends Notification
{
    public function __construct(public readonly string $schoolName, public readonly string $url, public readonly bool $newAccount) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('ui.staff.mail.subject', ['school' => $this->schoolName]))
            ->line(__('ui.staff.mail.added', ['school' => $this->schoolName]))
            ->action(__($this->newAccount ? 'ui.staff.mail.set_password' : 'ui.staff.mail.sign_in'), $this->url)
            ->line(__($this->newAccount ? 'ui.staff.mail.expiry' : 'ui.staff.mail.existing'));
    }
}
