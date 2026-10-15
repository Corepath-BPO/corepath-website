<?php

namespace App\Support;

use App\Enums\RequestStatus;
use App\Models\AssetRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who signs off an asset request before Inventory does.
 *
 * The requester's own supervisor endorses it first: they know whether the
 * equipment or access is actually needed for the work. Only then does it reach
 * the inventory admins, who decide what to issue. Staff placed with a client
 * have no supervisor inside CorePath, so their requests go straight to
 * Inventory -- which is also the safety net when the field is empty.
 *
 * Routing reads the employee record live, like leave and overtime, so HR
 * reassigning a supervisor moves a waiting request with it.
 */
final class AssetRequestApproval
{
    /**
     * Whether this account is the named supervisor on the requester's record.
     */
    public static function isSupervisorOf(User $user, AssetRequest $assetRequest): bool
    {
        $supervisorId = $assetRequest->employee?->supervisor_id;

        return $supervisorId !== null && $supervisorId === $user->id;
    }

    /**
     * Whether the supervisor may still endorse or reject it.
     */
    public static function canEndorse(User $user, AssetRequest $assetRequest): bool
    {
        return $assetRequest->isAwaitingSupervisor() && self::isSupervisorOf($user, $assetRequest);
    }

    /**
     * Whether an inventory admin may approve or reject it now.
     *
     * An admin who is also the requester's supervisor does not have to endorse
     * from one screen and then approve from another: deciding here counts as
     * both, and the endorsement is recorded under their name.
     */
    public static function inventoryCanDecide(User $user, AssetRequest $assetRequest): bool
    {
        if ($assetRequest->status !== RequestStatus::Pending) {
            return false;
        }

        return ! $assetRequest->isAwaitingSupervisor() || self::isSupervisorOf($user, $assetRequest);
    }

    /**
     * Record the supervisor's endorsement, passing the request to Inventory.
     *
     * The note is required from the supervisor's own screen. It is null only
     * when an admin who supervises the requester endorses by deciding.
     */
    public static function endorse(AssetRequest $assetRequest, User $supervisor, ?string $note = null): void
    {
        $assetRequest->update([
            'endorsed_by_user_id' => $supervisor->id,
            'endorsed_at' => now(),
            'endorsement_note' => $note,
        ]);
    }

    /**
     * The requests filed by this account's own reports.
     *
     * @return Builder<AssetRequest>
     */
    public static function queueFor(User $supervisor): Builder
    {
        return AssetRequest::query()
            ->whereHas('employee', fn (Builder $employee) => $employee->where('supervisor_id', $supervisor->id));
    }

    /**
     * How many of them are still waiting on this supervisor, for the badge.
     */
    public static function pendingCountFor(User $supervisor): int
    {
        return self::queueFor($supervisor)
            ->where('status', RequestStatus::Pending)
            ->whereNull('endorsed_at')
            ->count();
    }
}
