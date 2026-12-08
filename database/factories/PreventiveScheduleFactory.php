<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\ScheduleStatus;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class PreventiveScheduleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'assigned_technician_id' => User::factory()->role(Role::Technician),
            'created_by' => User::factory()->role(Role::MaintenanceOfficer),
            'title' => 'Quarterly inspection',
            'interval_days' => 90,
            'next_due_date' => today()->addDays(60),
            'status' => ScheduleStatus::Scheduled,
        ];
    }
}
