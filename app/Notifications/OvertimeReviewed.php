<?php

namespace App\Notifications;

use App\Models\OvertimeRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OvertimeReviewed extends Notification implements ShouldQueue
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
        $decision = $overtime->status->label();

        $mail = (new MailMessage)
            ->subject('Your Overtime Request Was '.$decision)
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your overtime request for '.$overtime->work_date->format('M d, Y').' ('.(float) $overtime->hours.' hrs) has been '.strtolower($decision).'.');

        if ($overtime->review_note) {
            $mail->line('**Remarks:** '.$overtime->review_note);
        }

        return $mail->action('View My Overtime', route('overtime.index'));
    }
}
