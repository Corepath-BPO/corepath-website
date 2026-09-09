<?php

namespace App\Support;

use App\Enums\Module;
use App\Enums\OvertimeStatus;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who an overtime request goes to, and who is allowed to decide it.
 *
 * The same routing as leave, and for the same reason: the supervisor is the
 * only person who knows the extra hours were needed and were worked. Staff
 * placed with a client have no supervisor inside CorePath, so their requests
 * go to the admins -- which is also the safety net when the field has not been
 * filled in yet.
 *
 * HR is copied on every request. They pay it and reconcile it against
 * attendance, so they are told without being the ones asked to decide.
 */
final class OvertimeApproval
{
    /**
     * The people being asked to decide this request.
     *
     * @return Collection<int, User>
     */
    public static function approvers(OvertimeRequest $overtime): Collection
    {
        $supervisor = $overtime->user->employee?->supervisor;

        if ($supervisor !== null) {
            return collect([$supervisor]);
        }

        return User::query()->where('is_admin', true)->get();
    }

    /**
     * Everyone told the request was filed: whoever decides it, plus HR.
     *
     * Deduplicated, because a supervisor who is also an HR admin would
     * otherwise be emailed the same request twice.
     *
     * @return Collection<int, User>
     */
    public static function recipients(OvertimeRequest $overtime): Collection
    {
        return self::approvers($overtime)
            ->merge(User::query()->withModuleAccess(Module::Hr)->get())
            ->unique('id')
            ->values();
    }

    /**
     * Whether this account may approve or reject this request.
     *
     * HR keeps the override so a request is not stranded while a supervisor is
     * away, and every decision records who made it either way.
     */
    public static function canDecide(User $user, OvertimeRequest $overtime): bool
    {
        if (! $overtime->status->isOpen()) {
            return false;
        }

        return $user->canAccessModule(Module::Hr) || self::isSupervisorOf($user, $overtime);
    }

    /**
     * Whether this account is the named supervisor on the requester's record.
     */
    public static function isSupervisorOf(User $user, OvertimeRequest $overtime): bool
    {
        $supervisorId = $overtime->user->employee?->supervisor_id;

        return $supervisorId !== null && $supervisorId === $user->id;
    }

    /**
     * The requests a supervisor is being asked to decide.
     *
     * @return Builder<OvertimeRequest>
     */
    public static function queueFor(User $supervisor): Builder
    {
        return OvertimeRequest::query()
            ->whereIn('user_id', $supervisor->subordinateUserIds());
    }

    /**
     * How many of them are still waiting, for the sidebar badge.
     */
    public static function pendingCountFor(User $supervisor): int
    {
        return self::queueFor($supervisor)
            ->where('status', OvertimeStatus::Pending)
            ->count();
    }
}
