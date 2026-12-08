<?php

namespace App\Enums;

enum Role: string
{
    use HasValues;

    case SystemAdministrator = 'SystemAdministrator';
    case DepartmentStaff = 'DepartmentStaff';
    case MaintenanceOfficer = 'MaintenanceOfficer';
    case Technician = 'Technician';
    case HospitalManagement = 'HospitalManagement';

    public function label(): string
    {
        return preg_replace('/(?<!^)[A-Z]/', ' $0', $this->value);
    }

    /** Name of the first page this role sees after signing in. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::SystemAdministrator => 'users.index',
            self::DepartmentStaff => 'requests.index',
            self::MaintenanceOfficer, self::HospitalManagement => 'dashboard',
            self::Technician => 'tasks.index',
        };
    }

    /** @return array<string, string> Left menu: route name => label. */
    public function menu(): array
    {
        return match ($this) {
            self::SystemAdministrator => [
                'users.index' => 'Users & Roles',
                'departments.index' => 'Departments',
                'audit.index' => 'Audit Log',
            ],
            self::DepartmentStaff => [
                'requests.index' => 'My Requests',
                'requests.create' => 'Report a Fault',
            ],
            self::MaintenanceOfficer => [
                'dashboard' => 'Dashboard',
                'equipment.index' => 'Equipment',
                'requests.index' => 'Maintenance Requests',
                'schedules.index' => 'Preventive Maintenance',
                'parts.index' => 'Spare Parts',
                'reports.index' => 'Reports',
            ],
            self::Technician => [
                'tasks.index' => 'My Tasks',
                'schedules.index' => 'Preventive Tasks',
                'notifications.index' => 'Notifications',
            ],
            self::HospitalManagement => [
                'dashboard' => 'Dashboard',
                'reports.index' => 'Reports',
                'equipment.index' => 'Equipment',
            ],
        };
    }
}
