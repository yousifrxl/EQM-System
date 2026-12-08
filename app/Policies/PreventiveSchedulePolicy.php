<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\PreventiveSchedule;
use App\Models\User;

class PreventiveSchedulePolicy
{
    public function view(User $user, PreventiveSchedule $schedule): bool
    {
        return $user->hasRole(Role::MaintenanceOfficer) || $this->isAssigned($user, $schedule);
    }

    public function complete(User $user, PreventiveSchedule $schedule): bool
    {
        return $schedule->is_active && $this->isAssigned($user, $schedule);
    }

    private function isAssigned(User $user, PreventiveSchedule $schedule): bool
    {
        return $user->hasRole(Role::Technician) && $schedule->assigned_technician_id === $user->id;
    }
}
