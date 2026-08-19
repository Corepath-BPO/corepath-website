<?php

namespace App\Support;

use App\Enums\LeaveStatus;
use App\Enums\Module;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Who a leave application goes to, and who is allowed to decide it.
 *
 * A staff member's own supervisor signs off their leave. Staff placed with a
 * client have no supervisor inside CorePath, and their applications go to the
 * admins as they always did -- which is also the safety net if nobody has got
 * round to filling the field in yet.
 *
 * HR is copied either way. They own the leave ledger and the records, so they
 * are told about every application without being the ones asked to decide it.
 */
final class LeaveApproval
{
    /**
     * The people being asked to decide this application.
     *
     * @return Collection<int, User>
     */
    public static function approvers(LeaveRequest $leave): Collection
    {
        $supervisor = $leave->user->employee?->supervisor;

        if ($supervisor !== null) {
            return collect([$supervisor]);
        }

        return User::query()->where('is_admin', true)->get();
    }

    /**
     * Everyone told the application was filed: whoever decides it, plus HR.
     *
     * Deduplicated, because a supervisor who is also an HR admin would
     * otherwise be emailed the same application twice.
     *
     * @return Collection<int, User>
     */
    public static function recipients(LeaveRequest $leave): Collection
    {
        return self::approvers($leave)
            ->merge(User::query()->withModuleAccess(Module::Hr)->get())
            ->unique('id')
            ->values();
    }

    /**
     * Whether this account may approve or reject this application.
     *
     * HR keeps the override. Routing an application to a supervisor should not
     * strand it when that person is away, and every decision records who made
     * it either way.
     */
    public static function canDecide(User $user, LeaveRequest $leave): bool
    {
        if ($leave->status !== LeaveStatus::Pending) {
            return false;
        }

        return $user->canAccessModule(Module::Hr) || self::isSupervisorOf($user, $leave);
    }

    /**
     * Whether this account is the named supervisor on the application's
     * employee record.
     */
    public static function isSupervisorOf(User $user, LeaveRequest $leave): bool
    {
        $supervisorId = $leave->user->employee?->supervisor_id;

        return $supervisorId !== null && $supervisorId === $user->id;
    }

    /**
     * The applications a supervisor is being asked to decide.
     *
     * @return Builder<LeaveRequest>
     */
    public static function queueFor(User $supervisor): Builder
    {
        return LeaveRequest::query()
            ->whereIn('user_id', $supervisor->subordinateUserIds());
    }

    /**
     * How many of them are still waiting, for the sidebar badge.
     */
    public static function pendingCountFor(User $supervisor): int
    {
        return self::queueFor($supervisor)
            ->where('status', LeaveStatus::Pending)
            ->count();
    }
}
