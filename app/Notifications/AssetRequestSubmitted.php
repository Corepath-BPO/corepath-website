<?php

namespace App\Notifications;

use App\Enums\RequestItemKind;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a supervisor that one of their reports asked for equipment or access,
 * and that Inventory will not see it until they endorse it.
 */
class AssetRequestSubmitted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public AssetRequest $assetRequest) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assetRequest = $this->assetRequest->loadMissing(['employee.user:id,name', 'items']);
        $requester = $assetRequest->employee?->user?->name ?? 'A team member';

        $items = $assetRequest->items
            ->map(fn (AssetRequestItem $item): ?string => $item->kind === RequestItemKind::Asset
                ? $item->asset_type?->label()
                : $item->account_system?->label())
            ->filter()
            ->implode(', ');

        $message = (new MailMessage)
            ->subject('Asset Request Awaiting Your Endorsement — '.$requester)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($requester.' asked for equipment or access. It goes to Inventory once you endorse it.')
            ->line('**Requested:** '.($items !== '' ? $items : '—'));

        if ($assetRequest->note) {
            $message->line('**Note:** '.$assetRequest->note);
        }

        return $message->action('Review Asset Request', route('asset-approvals.index'));
    }
}
