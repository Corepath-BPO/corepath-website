<?php

namespace App\Notifications;

use App\Enums\CashAdvanceStatus;
use App\Models\CashAdvance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the requester the outcome. Sent only to them.
 */
class CashAdvanceReviewed extends Notification
{
    use Queueable;

    public function __construct(public CashAdvance $cashAdvance) {}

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
            ->subject(__('Your cash advance request has been reviewed'))
            ->line(__('Your cash advance request was :status.', [
                'status' => strtolower($this->cashAdvance->status->label()),
            ]));

        if (($note = trim((string) $this->cashAdvance->review_note)) !== '') {
            $message->line(__('Note: :note', ['note' => $note]));
        }

        return $message->action(__('View your requests'), route('cash-advances.index'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'cash_advance_id' => $this->cashAdvance->id,
            'status' => $this->cashAdvance->status->value,
            'approved' => $this->cashAdvance->status === CashAdvanceStatus::Approved,
            'message' => __('Your cash advance request was :status.', [
                'status' => strtolower($this->cashAdvance->status->label()),
            ]),
            'route' => 'cash-advances.index',
        ];
    }
}
