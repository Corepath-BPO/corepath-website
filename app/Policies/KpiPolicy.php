<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\Kpi;
use App\Models\User;

/**
 * Who may define a KPI.
 *
 * HR, and nobody else. Everyone else reads them: an employee sees the set for
 * their own position on their 201 File, which is the point of writing them
 * down. Defining what somebody is measured on is a different act from being
 * measured, and only one of them needs a lock.
 *
 * Route-level module access already keeps non-HR admins out of these routes;
 * the policy keeps it true if they are ever mounted somewhere else. If the
 * circle needs to widen, it widens in manage() and nowhere else.
 */
class KpiPolicy
{
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Kpi $kpi): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Kpi $kpi): bool
    {
        return $this->manage($user);
    }
}
