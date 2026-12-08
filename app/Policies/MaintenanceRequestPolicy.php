<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\MaintenanceRequest;
use App\Models\User;

class MaintenanceRequestPolicy
{
    public function view(User $user, MaintenanceRequest $request): bool
    {
        return match ($user->role) {
            Role::MaintenanceOfficer, Role::HospitalManagement => true,
            Role::DepartmentStaff => $this->belongsToDepartment($user, $request),
            Role::Technician => $request->tasks()->where('technician_id', $user->id)->exists(),
            Role::SystemAdministrator => false,
        };
    }

    /** Answer the officer's request for more information (FR-23). */
    public function respond(User $user, MaintenanceRequest $request): bool
    {
        return $user->hasRole(Role::DepartmentStaff)
            && $this->belongsToDepartment($user, $request)
            && $request->isWaitingForInfo();
    }

    /** The reporting department or the officer confirms the repair (FR-18). */
    public function close(User $user, MaintenanceRequest $request): bool
    {
        return $request->status === RequestStatus::Complete
            && ($user->hasRole(Role::MaintenanceOfficer)
                || ($user->hasRole(Role::DepartmentStaff) && $this->belongsToDepartment($user, $request)));
    }

    private function belongsToDepartment(User $user, MaintenanceRequest $request): bool
    {
        return $request->reporter_id === $user->id
            || ($user->department_id !== null && $request->equipment->department_id === $user->department_id);
    }
}
