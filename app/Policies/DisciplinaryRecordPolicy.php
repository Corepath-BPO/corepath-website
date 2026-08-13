<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\User;

/**
 * Who may see a disciplinary record.
 *
 * Two parties, and no others: the employee it concerns, and HR. Deliberately
 * narrower than the 201 file, which any admin who can open a staff record can
 * read -- being able to see someone's file is not the same as being entitled
 * to read what they were disciplined for.
 *
 * Every controller that touches these records authorises through here, so this
 * is the one place the lock has to hold. If the circle needs to widen -- an
 * operations lead, a named officer -- it widens in canManage() and nowhere
 * else.
 */
class DisciplinaryRecordPolicy
{
    /**
     * Whether this user is one of the people who administers discipline.
     */
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    /**
     * Whether this user may see the records kept on this employee.
     *
     * The employee themself, or HR. An admin without HR access is not on the
     * list, deliberately: Inventory and Recruitment have no business here.
     */
    public function viewFileOf(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id || $this->manage($user);
    }

    public function view(User $user, DisciplinaryRecord $record): bool
    {
        return $this->viewFileOf($user, $record->employee);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, DisciplinaryRecord $record): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, DisciplinaryRecord $record): bool
    {
        return $this->manage($user);
    }

    /**
     * Only the employee it concerns may say they have seen it. HR confirming
     * on someone's behalf would make the record worthless as evidence that it
     * was received.
     */
    public function acknowledge(User $user, DisciplinaryRecord $record): bool
    {
        return $record->employee->user_id === $user->id;
    }
}
