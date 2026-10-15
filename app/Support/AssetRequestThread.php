<?php

namespace App\Support;

use App\Enums\Module;
use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\AssetRequestComment;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * The conversation on an asset request, read the same way on every screen.
 *
 * Three parties appear in it: the person asking, their supervisor, and
 * Inventory. Only the supervisor and Inventory post comments; the requester
 * reads the thread but speaks only through the note they filed with. The note they filed with, the supervisor's endorsement and any
 * rejection reason are already stored on the request itself, so they are
 * folded into the thread where they happened rather than copied into it.
 */
final class AssetRequestThread
{
    /**
     * Whether this account may post on this request: the requester's
     * supervisor or Inventory, never the requester -- not even one who holds
     * Inventory access themselves.
     */
    public static function canComment(User $user, AssetRequest $assetRequest): bool
    {
        if (! $assetRequest->acceptsComments() || $assetRequest->employee?->user_id === $user->id) {
            return false;
        }

        return AssetRequestApproval::isSupervisorOf($user, $assetRequest)
            || $user->canAccessModule(Module::Inventory);
    }

    /**
     * Every entry, oldest first.
     *
     * Expects employee.user, endorsedBy, reviewedBy and comments.author loaded.
     *
     * @return list<array{id: string, author: string, role: string, body: string, kind: string, at: string}>
     */
    public static function entries(AssetRequest $assetRequest): array
    {
        $requester = $assetRequest->employee?->user;

        $entries = collect();

        if ($assetRequest->note) {
            $entries->push(self::entry('note', $requester?->name, 'Requester', $assetRequest->note, $assetRequest->created_at));
        }

        if ($assetRequest->endorsed_at && $assetRequest->endorsement_note) {
            $entries->push(self::entry('endorsement', $assetRequest->endorsedBy?->name, 'Supervisor', $assetRequest->endorsement_note, $assetRequest->endorsed_at));
        }

        if ($assetRequest->status === RequestStatus::Rejected && $assetRequest->decision_reason) {
            $entries->push(self::entry(
                'rejection',
                $assetRequest->reviewedBy?->name,
                $assetRequest->reviewed_by_user_id === $assetRequest->endorsed_by_user_id
                    || $assetRequest->reviewed_by_user_id === $assetRequest->employee?->supervisor_id ? 'Supervisor' : 'Inventory',
                $assetRequest->decision_reason,
                $assetRequest->reviewed_at,
            ));
        }

        foreach ($assetRequest->comments as $comment) {
            $entries->push(self::entry(
                'comment',
                $comment->author?->name,
                self::role($comment, $assetRequest),
                $comment->body,
                $comment->created_at,
                'comment-'.$comment->id,
            ));
        }

        return $entries
            ->sortBy('sort')
            ->map(fn (array $entry): array => collect($entry)->except('sort')->all())
            ->values()
            ->all();
    }

    private static function role(AssetRequestComment $comment, AssetRequest $assetRequest): string
    {
        return match (true) {
            $comment->user_id !== null && $comment->user_id === $assetRequest->employee?->user_id => 'Requester',
            $comment->user_id !== null && $comment->user_id === $assetRequest->employee?->supervisor_id => 'Supervisor',
            default => 'Inventory',
        };
    }

    /**
     * @return array{id: string, author: string, role: string, body: string, kind: string, at: string, sort: string}
     */
    private static function entry(string $kind, ?string $author, string $role, string $body, ?CarbonInterface $at, ?string $id = null): array
    {
        return [
            'id' => $id ?? $kind,
            'author' => $author ?? 'Removed account',
            'role' => $role,
            'body' => $body,
            'kind' => $kind,
            'at' => $at?->format('M j, g:ia') ?? '',
            'sort' => ($at?->format('YmdHis') ?? '0').'-'.($id ?? $kind),
        ];
    }
}
