<?php

namespace App\Notifications;

use App\Enums\LeaveStatus;
use App\Models\LeaveMonetization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveMonetizationReviewed extends Notification implements ShouldQueue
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
        $approved = $monetization->status === LeaveStatus::Approved;
        $decision = $monetization->status->label();

        $mail = (new MailMessage)
            ->subject('Your Leave Cash-Out Request Was '.$decision)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your request to monetize '.$monetization->days.' leave credit day(s) has been '.strtolower($decision).'.');

        if ($approved) {
            $mail->line('**Remaining balance:** '.$monetization->leave_balance_after.' days');
        }

        if ($monetization->review_note) {
            $mail->line('**Remarks:** '.$monetization->review_note);
        }

        return $mail->action('View My Leaves', route('leaves.index'));
    }
}
