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
        return ['mail', 'database'];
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

    /**
     * What the header bell shows.
     *
     * @return array{leave_monetization_id: int, status: string, approved: bool, message: string, route: string}
     */
    public function toArray(object $notifiable): array
    {
        $monetization = $this->monetization;

        return [
            'leave_monetization_id' => $monetization->id,
            'status' => $monetization->status->value,
            'approved' => $monetization->status === LeaveStatus::Approved,
            'message' => __('Your request to cash out :days leave day(s) was :decision.', [
                'days' => $monetization->days,
                'decision' => strtolower($monetization->status->label()),
            ]),
            'route' => 'leaves.index',
        ];
    }
}
