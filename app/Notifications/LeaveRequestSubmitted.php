<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\LeaveApproval;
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
        $decides = $this->decides($notifiable);

        $mail = (new MailMessage)
            ->subject(($decides ? 'Leave Request Awaiting Approval — ' : 'Leave Request Filed — ').$leave->user->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($decides
                ? $leave->user->name.' submitted a leave request that needs your review.'
                // HR is copied on every application without being the one
                // asked to decide it, so the mail should not read as a task.
                : $leave->user->name.' submitted a leave request. You are copied as HR — '.$this->approverLine().' is reviewing it.')
            ->line('**Type:** '.$type.($leave->leave_type_other ? ' ('.$leave->leave_type_other.')' : ''))
            ->line('**Dates:** '.$leave->start_date->format('M d, Y').' – '.$leave->end_date->format('M d, Y').' ('.$leave->days.' '.($leave->days === 1 ? 'day' : 'days').')')
            ->line('**Reason:** '.$leave->reason);

        return $mail->action(
            $decides ? 'Review Leave Request' : 'Open Leave Requests',
            $this->reviewUrl($notifiable),
        );
    }

    /**
     * Whether this recipient is being asked to decide, rather than copied.
     */
    private function decides(object $notifiable): bool
    {
        return $notifiable instanceof User
            && LeaveApproval::approvers($this->leave)->contains('id', $notifiable->id);
    }

    /**
     * Who the application went to, for the line HR reads.
     */
    private function approverLine(): string
    {
        $supervisor = $this->leave->user->employee?->supervisor;

        return $supervisor?->name ?? 'An administrator';
    }

    /**
     * Where this recipient can act on it.
     *
     * A supervisor who is not an admin has no access to the HR queue, so they
     * are sent to their own approvals screen instead of a link that would only
     * give them a 403.
     */
    private function reviewUrl(object $notifiable): string
    {
        if ($notifiable instanceof User && ! $notifiable->isAdmin()) {
            return route('leave-approvals.index');
        }

        return route('admin.leave-requests.index');
    }
}
