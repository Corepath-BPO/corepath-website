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

        return $employee->user_id === $user->id && ! $employee->hasSubmittedFile();
    }

    /**
     * Whether the employee may submit their 201 File and accept the
     * declaration. Only the owner, and only while it is still unsubmitted.
     */
    public function submitFile(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id && ! $employee->hasSubmittedFile();
    }
}
