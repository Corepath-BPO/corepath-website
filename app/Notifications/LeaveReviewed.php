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
        return ['mail', 'database'];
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

    /**
     * What the header bell shows.
     *
     * @return array{leave_request_id: int, status: string, approved: bool, message: string, route: string}
     */
    public function toArray(object $notifiable): array
    {
        $leave = $this->leave;

        return [
            'leave_request_id' => $leave->id,
            'status' => $leave->status->value,
            'approved' => $leave->status === LeaveStatus::Approved,
            'message' => __('Your :type for :start – :end was :decision.', [
                'type' => $leave->leave_type->label(),
                'start' => $leave->start_date->format('M j'),
                'end' => $leave->end_date->format('M j, Y'),
                'decision' => strtolower($leave->status->label()),
            ]),
            'route' => 'leaves.index',
        ];
    }
}
