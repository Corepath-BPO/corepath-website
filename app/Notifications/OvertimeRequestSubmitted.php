<?php

namespace App\Notifications;

use App\Models\OvertimeRequest;
use App\Models\User;
use App\Support\OvertimeApproval;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OvertimeRequestSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OvertimeRequest $overtime) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $overtime = $this->overtime;
        $decides = $this->decides($notifiable);

        return (new MailMessage)
            ->subject(($decides ? 'Overtime Awaiting Approval — ' : 'Overtime Filed — ').$overtime->user->name)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($decides
                ? $overtime->user->name.' filed an overtime request that needs your review.'
                // HR is copied on every request without being the one asked to
                // decide it, so the mail should not read as a task.
                : $overtime->user->name.' filed an overtime request. You are copied as HR — '.$this->approverLine().' is reviewing it.')
            ->line('**Date:** '.$overtime->work_date->format('M d, Y'))
            ->line('**Window:** '.$overtime->started_at->format('g:i A').' – '.$overtime->ended_at->format('g:i A').' ('.(float) $overtime->hours.' hrs)')
            ->line('**Reason:** '.$overtime->reason)
            ->action(
                $decides ? 'Review Overtime Request' : 'Open Overtime Requests',
                $this->reviewUrl($notifiable),
            );
    }

    /**
     * Whether this recipient is being asked to decide, rather than copied.
     */
    private function decides(object $notifiable): bool
    {
        return $notifiable instanceof User
            && OvertimeApproval::approvers($this->overtime)->contains('id', $notifiable->id);
    }

    /**
     * Who the request went to, for the line HR reads.
     */
    private function approverLine(): string
    {
        return $this->overtime->user->employee?->supervisor?->name ?? 'An administrator';
    }

    /**
     * Where this recipient can act on it.
     *
     * A supervisor who is not an admin cannot reach the HR queue, so they are
     * sent to their own screen rather than a link that would only 403.
     */
    private function reviewUrl(object $notifiable): string
    {
        if ($notifiable instanceof User && ! $notifiable->isAdmin()) {
            return route('overtime-approvals.index');
        }

        return route('admin.overtime-requests.index');
    }
}
