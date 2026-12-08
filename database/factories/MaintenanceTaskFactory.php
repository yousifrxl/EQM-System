<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Enums\TaskStatus;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceTaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_id' => MaintenanceRequest::factory()->status(RequestStatus::Assigned),
            'technician_id' => User::factory()->role(Role::Technician),
            'assigned_by' => User::factory()->role(Role::MaintenanceOfficer),
            'assigned_at' => now(),
            'labor_cost' => 0,
            'status' => TaskStatus::Assigned,
        ];
    }

    public function inProgress(): static
    {
        return $this->state([
            'request_id' => MaintenanceRequest::factory()->status(RequestStatus::InProgress),
            'started_at' => now()->subHour(),
            'status' => TaskStatus::InProgress,
        ]);
    }
}
