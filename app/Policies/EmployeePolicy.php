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

    public function update(User $user, Employee $employee): bool
    {
        return $this->view($user, $employee);
    }
}
