<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestSubmitted extends Notification implements ShouldQueue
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
        $type = $leave->leave_type->label();

        return (new MailMessage)
            ->subject('Leave Request Awaiting Approval — '.$leave->user->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($leave->user->name.' submitted a leave request that needs your review.')
            ->line('**Type:** '.$type.($leave->leave_type_other ? ' ('.$leave->leave_type_other.')' : ''))
            ->line('**Dates:** '.$leave->start_date->format('M d, Y').' – '.$leave->end_date->format('M d, Y').' ('.$leave->days.' '.($leave->days === 1 ? 'day' : 'days').')')
            ->line('**Reason:** '.$leave->reason)
            ->action('Review Leave Requests', route('admin.leave-requests.index'));
    }
}
