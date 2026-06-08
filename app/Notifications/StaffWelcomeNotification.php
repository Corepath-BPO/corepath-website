<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffWelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $temporaryPassword) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to '.config('app.name').' — Your Account Is Ready')
            ->greeting('Hello '.$notifiable->name.'!')
            ->line('An account has been created for you on the '.config('app.name').' staff portal.')
            ->line('Use the temporary credentials below to sign in. You will be asked to set a new password and complete your profile on first login.')
            ->line('**Email:** '.$notifiable->email)
            ->line('**Temporary password:** '.$this->temporaryPassword)
            ->action('Log In', route('login'))
            ->line('For your security, please change this password as soon as you sign in.');
    }
}
