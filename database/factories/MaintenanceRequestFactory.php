<?php

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MaintenanceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'request_no' => 'REQ-T-'.fake()->unique()->numberBetween(1, 9_999_999),
            'equipment_id' => Equipment::factory(),
            'reporter_id' => User::factory(),
            'description' => fake()->sentence(),
            'reported_at' => now(),
            'status' => RequestStatus::Submitted,
        ];
    }

    public function status(RequestStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
