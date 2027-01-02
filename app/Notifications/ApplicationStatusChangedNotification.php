<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $applicationId,
        public string $opportunityTitle,
        public ApplicationStatus $from,
        public ApplicationStatus $to,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Your application for {$this->opportunityTitle} was updated")
            ->line("It moved from {$this->from->value} to {$this->to->value}.")
            ->action('View your dashboard', route('dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'application_id' => $this->applicationId,
            'opportunity' => $this->opportunityTitle,
            'from' => $this->from->value,
            'to' => $this->to->value,
        ];
    }
}
