<?php

namespace App\Notifications;

use App\Models\DisciplinaryRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the supervisor, or HR's list, that an employee has sent their written
 * explanation.
 *
 * Two sends rather than one with copies: the supervisor reads replies on the
 * team screen and HR on the staff record, and neither can open the other's.
 *
 * Who and which record only. The explanation stays behind the login for the
 * same reason the record does.
 */
class DisciplinaryReplyReceived extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $cc
     */
    public function __construct(
        public DisciplinaryRecord $record,
        public string $link,
        public array $cc = [],
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('An employee has replied to a disciplinary record'))
            ->line(__(':employee has sent their written explanation for the :action dated :date.', [
                'employee' => $this->record->employee->user?->name ?? __('An employee'),
                'action' => $this->record->actionLabel(),
                'date' => $this->record->incident_date->toFormattedDateString(),
            ]))
            ->action(__('Read the reply'), $this->link)
            ->line(__('The explanation and any documents are on that page.'));

        foreach ($this->cc as $address) {
            $message->cc($address);
        }

        return $message;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'disciplinary_record_id' => $this->record->id,
            'employee_name' => $this->record->employee->user?->name,
        ];
    }
}
