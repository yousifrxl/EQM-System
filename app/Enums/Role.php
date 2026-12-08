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

    /** @return array<string, string> Menu in the top bar: route name => label. */
    public function menu(): array
    {
        return match ($this) {
            self::SystemAdministrator => [
                'users.index' => 'Users',
                'departments.index' => 'Departments',
                'audit.index' => 'Audit log',
            ],
            self::DepartmentStaff => [
                'requests.index' => 'Requests',
                'requests.create' => 'Report a fault',
            ],
            self::MaintenanceOfficer => [
                'dashboard' => 'Today',
                'requests.index' => 'Requests',
                'equipment.index' => 'Equipment',
                'schedules.index' => 'Preventive',
                'parts.index' => 'Parts',
                'reports.index' => 'Reports',
            ],
            self::Technician => [
                'tasks.index' => 'Repairs',
                'schedules.index' => 'Preventive',
            ],
            self::HospitalManagement => [
                'dashboard' => 'Overview',
                'reports.index' => 'Reports',
                'equipment.index' => 'Equipment',
            ],
        };
    }
}
