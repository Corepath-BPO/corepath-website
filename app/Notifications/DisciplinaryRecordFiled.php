<?php

namespace App\Notifications;

use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an employee a disciplinary record has been filed on them, with HR's
 * list copied.
 *
 * The action and the date in the body, with the documents filed alongside it
 * attached, so the employee and HR's list have the signed notice itself.
 * What happened and what is expected stay behind the login. Attachments stop
 * at MAX_ATTACHMENT_BYTES so the message is not bounced; anything past that is
 * only on the page.
 */
class DisciplinaryRecordFiled extends Notification
{
    use Queueable;

    /**
     * Most providers refuse a message over 25 MB, and encoding adds a third.
     */
    public const MAX_ATTACHMENT_BYTES = 15 * 1024 * 1024;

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

        $attachedBytes = 0;
        $leftOut = 0;

        foreach ($this->record->attachments()->where('is_reply', false)->oldest('id')->get() as $file) {
            /** @var DisciplinaryRecordAttachment $file */
            if ($attachedBytes + $file->size > self::MAX_ATTACHMENT_BYTES) {
                $leftOut++;

                continue;
            }

            $attachedBytes += $file->size;
            $message->attach(
                Attachment::fromStorageDisk('local', $file->file_path)
                    ->as($file->original_name)
                    ->withMime($file->mime_type ?? 'application/octet-stream'),
            );
        }

        if ($leftOut > 0) {
            $message->line(trans_choice('{1} One more file was too large to attach; it is on the page.|[2,*] :count more files were too large to attach; they are on the page.', $leftOut));
        }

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
