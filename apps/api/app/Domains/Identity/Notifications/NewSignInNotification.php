<?php

namespace App\Domains\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewSignInNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $deviceName, public readonly string $when) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');

        return (new MailMessage)
            ->subject("New sign-in to your {$app} account")
            ->line("Your account was just signed in on **{$this->deviceName}** ({$this->when}).")
            ->line('If this was you, there is nothing to do.')
            ->line('If not, open the app, go to You → Security → Devices to sign that device out, and turn on 2-step verification.');
    }
}
