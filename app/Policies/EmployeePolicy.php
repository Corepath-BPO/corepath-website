<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function view(User $user, Employee $employee): bool
    {
        return $user->is_admin || $employee->user_id === $user->id;
    }

    /**
     * Every 201 File controller authorises through here, so this is the one
     * place the lock has to hold.
     *
     * Staff may edit their own file only until they submit it. After that the
     * file is a declared record and changes go through a change request an
     * admin approves. Admins are never blocked -- HR still has to be able to
     * correct records directly.
     */
    public function update(User $user, Employee $employee): bool
    {
        if ($user->is_admin) {
            return true;
        }

        return $employee->user_id === $user->id && $employee->ownerCanEditFile();
    }

    /**
     * The profile's self-description -- about me, quote, interests, skill
     * levels. Not part of the declared record, so the 201 lock does not
     * apply: a certified employee can still describe themselves.
     */
    public function updateProfile(User $user, Employee $employee): bool
    {
        return $user->is_admin || $employee->user_id === $user->id;
    }

    /**
     * Whether the employee may submit their 201 File and accept the
     * declaration. Only the owner, only while unsubmitted, and only when a
     * declaration is actually required of them -- staff who predate the
     * declaration are not made to certify retroactively.
     */
    public function submitFile(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id
            && $employee->declaration_required
            && ! $employee->hasSubmittedFile();
    }

    /**
     * Anyone who can see the file may ask for it to be corrected.
     */
    public function requestFileChange(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id;
    }
}
