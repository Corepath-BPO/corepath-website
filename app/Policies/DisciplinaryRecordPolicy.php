<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\DisciplinaryRecord;
use App\Models\DisciplinaryRecordAttachment;
use App\Models\Employee;
use App\Models\User;

/**
 * Who may see and write a disciplinary record.
 *
 * Four parties, each with a different reach:
 *
 *  - the employee it concerns reads their own, and acknowledges it and then
 *    HR's decision on it -- the twin notices;
 *  - their supervisor files against them, reads their whole history, and may
 *    correct what they themselves filed until the employee acknowledges it;
 *  - HR files, edits and deletes anything;
 *  - any other admin reads, and nothing more.
 *
 * Every controller that touches these records authorises through here, so this
 * is the one place the lock has to hold.
 */
class DisciplinaryRecordPolicy
{
    /**
     * Whether this user administers discipline across the company.
     */
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    /**
     * Whether this user may open the team discipline screen at all: anyone who
     * supervises somebody.
     */
    public function viewAny(User $user): bool
    {
        return $user->supervisesAnyone();
    }

    /**
     * Whether this user may see the records kept on this employee.
     */
    public function viewFileOf(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id
            || $user->isAdmin()
            || $this->supervises($user, $employee);
    }

    public function view(User $user, DisciplinaryRecord $record): bool
    {
        return $this->viewFileOf($user, $record->employee);
    }

    /**
     * HR against anyone; a supervisor against their own direct reports.
     */
    public function fileAgainst(User $user, Employee $employee): bool
    {
        return $this->manage($user) || $this->supervises($user, $employee);
    }

    /**
     * HR always. A supervisor only what they filed, and only until the
     * employee has acknowledged it -- after that the record is evidence of
     * what was received, and changing it would change the evidence.
     */
    public function update(User $user, DisciplinaryRecord $record): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return $record->issued_by === $user->id
            && ! $record->isAcknowledged()
            && $this->supervises($user, $record->employee);
    }

    public function delete(User $user, DisciplinaryRecord $record): bool
    {
        return $this->update($user, $record);
    }

    /**
     * Only the employee it concerns may say they have seen it. Anyone
     * confirming on their behalf would make the record worthless as evidence
     * that it was received.
     */
    public function acknowledge(User $user, DisciplinaryRecord $record): bool
    {
        return $record->employee->user_id === $user->id;
    }

    /**
     * The employee confirming they received a file HR put on their record.
     * Their own reply files are theirs and ask for no receipt.
     */
    public function acknowledgeFile(User $user, DisciplinaryRecord $record, DisciplinaryRecordAttachment $attachment): bool
    {
        return $record->employee->user_id === $user->id && ! $attachment->is_reply;
    }

    /**
     * The employee confirming they received HR's decision: their own record,
     * and only once there is a decision to have received. Nobody confirms on
     * their behalf, for the same reason as the notice itself.
     */
    public function acknowledgeDecision(User $user, DisciplinaryRecord $record): bool
    {
        return $record->employee->user_id === $user->id && $record->isReviewed();
    }

    /**
     * The employee answering in writing: their own record, one that asks for
     * a reply, and only once -- a sent reply is evidence and stays as sent.
     */
    public function reply(User $user, DisciplinaryRecord $record): bool
    {
        return $record->employee->user_id === $user->id && $record->awaitsReply();
    }

    /**
     * HR concluding on the employee's reply: only once it is in, and only
     * once -- the conclusion is part of the record from then on.
     */
    public function review(User $user, DisciplinaryRecord $record): bool
    {
        return $this->manage($user) && $record->hasReplied() && ! $record->isReviewed();
    }

    /**
     * The employee's supervisor, as set on their staff record. Nobody
     * supervises themselves for this purpose, whatever the record says.
     */
    private function supervises(User $user, Employee $employee): bool
    {
        return $employee->supervisor_id === $user->id
            && $employee->user_id !== $user->id;
    }
}
