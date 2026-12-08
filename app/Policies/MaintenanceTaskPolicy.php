<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\MaintenanceTask;
use App\Models\User;

class MaintenanceTaskPolicy
{
    public function view(User $user, MaintenanceTask $task): bool
    {
        return $user->hasRole(Role::Technician) && $task->technician_id === $user->id;
    }

    /** Only the assigned technician, only the newest assignment, and only until it is complete. */
    public function update(User $user, MaintenanceTask $task): bool
    {
        return $this->view($user, $task) && $task->status !== TaskStatus::Complete && $task->isCurrent();
    }
}
