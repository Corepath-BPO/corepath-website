<?php

namespace App\Notifications;

use App\Models\LeaveMonetization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveMonetizationSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public LeaveMonetization $monetization) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $monetization = $this->monetization;

        $mail = (new MailMessage)
            ->subject('Leave Cash-Out Request Awaiting Approval — '.$monetization->user->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($monetization->user->name.' requested to monetize leave credits and needs your review.')
            ->line('**Days to cash out:** '.$monetization->days);

        if ($monetization->reason) {
            $mail->line('**Reason:** '.$monetization->reason);
        }

        return $mail->action('Review Cash-Out Requests', route('admin.leave-monetizations.index'));
    }
}
