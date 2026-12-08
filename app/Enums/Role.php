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

    /** @return array<string, array{string, string}> Side menu: route name => label and icon. */
    public function menu(): array
    {
        return match ($this) {
            self::SystemAdministrator => [
                'users.index' => ['Users', 'users'],
                'departments.index' => ['Departments', 'building-hospital'],
                'audit.index' => ['Audit log', 'history'],
            ],
            self::DepartmentStaff => [
                'requests.index' => ['Requests', 'clipboard-list'],
                'requests.create' => ['Report a fault', 'alert-triangle'],
            ],
            self::MaintenanceOfficer => [
                'dashboard' => ['Today', 'inbox'],
                'requests.index' => ['Requests', 'clipboard-list'],
                'equipment.index' => ['Equipment', 'device-heart-monitor'],
                'schedules.index' => ['Preventive', 'calendar-event'],
                'parts.index' => ['Parts', 'package'],
                'reports.index' => ['Reports', 'chart-bar'],
            ],
            self::Technician => [
                'tasks.index' => ['Repairs', 'tool'],
                'schedules.index' => ['Preventive', 'calendar-event'],
            ],
            self::HospitalManagement => [
                'dashboard' => ['Overview', 'inbox'],
                'reports.index' => ['Reports', 'chart-bar'],
                'equipment.index' => ['Equipment', 'device-heart-monitor'],
            ],
        };
    }
}
