<?php

namespace App\Notifications;

use App\Models\DisciplinaryRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an employee a disciplinary record has been filed on them, with HR's
 * list copied.
 *
 * The action and the date only. What happened, what is expected and the
 * attached scans stay behind the login: mail leaves the system, gets forwarded
 * and is kept by a provider, and these are the most sensitive records the
 * application holds. The email says there is something to read; the page says
 * what.
 */
class DisciplinaryRecordFiled extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $cc
     */
    public function __construct(public DisciplinaryRecord $record, public array $cc = []) {}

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
            ->subject(__('A disciplinary record has been filed'))
            ->line(__('A :action dated :date has been filed on the disciplinary record of :employee.', [
                'action' => $this->record->actionLabel(),
                'date' => $this->record->incident_date->toFormattedDateString(),
                'employee' => $this->record->employee->user?->name ?? __('an employee'),
            ]))
            ->line(__('Filed by :name.', ['name' => $this->record->issuer?->name ?? __('HR')]))
            ->action(__('Read and acknowledge it'), route('disciplinary-records.index'))
            ->line(__('The details are on that page. Please read the record and confirm you have seen it.'));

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
            'action' => $this->record->actionLabel(),
        ];
    }
}
