<?php

namespace App\Notifications;

use App\Enums\OvertimeStatus;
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
        return ['mail', 'database'];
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

    /**
     * What the header bell shows.
     *
     * @return array{overtime_request_id: int, status: string, approved: bool, message: string, route: string}
     */
    public function toArray(object $notifiable): array
    {
        $overtime = $this->overtime;

        return [
            'overtime_request_id' => $overtime->id,
            'status' => $overtime->status->value,
            'approved' => $overtime->status === OvertimeStatus::Approved,
            'message' => __('Your overtime on :date (:hours hrs) was :decision.', [
                'date' => $overtime->work_date->format('M j, Y'),
                'hours' => (float) $overtime->hours,
                'decision' => strtolower($overtime->status->label()),
            ]),
            'route' => 'overtime.index',
        ];
    }
}
