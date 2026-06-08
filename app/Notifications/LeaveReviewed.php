<?php

namespace App\Notifications;

use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public LeaveRequest $leave) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $leave = $this->leave;
        $approved = $leave->status === LeaveStatus::Approved;
        $decision = $leave->status->label();

        $mail = (new MailMessage)
            ->subject('Your Leave Request Was '.$decision)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your '.$leave->leave_type->label().' request for '.$leave->start_date->format('M d, Y').' – '.$leave->end_date->format('M d, Y').' has been '.strtolower($decision).'.');

        if ($approved && $leave->pay_status !== null) {
            $mail->line('**Pay status:** '.$leave->pay_status->label());
        }

        if ($leave->review_note) {
            $mail->line('**Remarks:** '.$leave->review_note);
        }

        return $mail->action('View My Leaves', route('leaves.index'));
    }
}
