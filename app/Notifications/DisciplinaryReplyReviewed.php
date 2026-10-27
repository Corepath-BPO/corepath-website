<?php

namespace App\Notifications;

use App\Models\DisciplinaryRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the employee HR has concluded on their reply.
 *
 * The outcome and HR's note stay behind the login, like everything else on
 * the record; the email only says there is a conclusion to read.
 */
class DisciplinaryReplyReviewed extends Notification
{
    use Queueable;

    public function __construct(public DisciplinaryRecord $record) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('HR has reviewed your reply'))
            ->line(__('HR has reviewed your reply to the :action dated :date.', [
                'action' => $this->record->actionLabel(),
                'date' => $this->record->incidentPeriod(),
            ]))
            ->action(__('Read and acknowledge the decision'), route('disciplinary-records.index'))
            ->line(__('The outcome is on that page. Please confirm you have received it.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'disciplinary_record_id' => $this->record->id,
        ];
    }
}
