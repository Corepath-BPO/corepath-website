<?php

namespace App\Notifications;

use App\Models\CashAdvance;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an approver a request is waiting.
 *
 * The amount and the reason stay out of the mail body. Mail leaves the
 * system, lands in an inbox that may be read on a shared screen, and is
 * retained by a provider -- none of which the pages themselves permit. The
 * notification says there is something to look at; the page says what.
 */
class CashAdvanceSubmitted extends Notification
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
        return (new MailMessage)
            ->subject(__('A cash advance request is waiting for you'))
            ->line(__(':name has submitted a cash advance request.', [
                'name' => $this->cashAdvance->requester?->name ?? __('A staff member'),
            ]))
            ->action(__('Review the request'), route('cash-advances.approvals.index'))
            ->line(__('The amount and reason are on that page.'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'cash_advance_id' => $this->cashAdvance->id,
            'requester_name' => $this->cashAdvance->requester?->name,
        ];
    }
}
