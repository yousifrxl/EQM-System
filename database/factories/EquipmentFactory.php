<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 9_999_999);

        return [
            'department_id' => Department::factory(),
            'asset_code' => "EQ-T$number",
            'name' => fake()->randomElement(['Infusion Pump', 'Patient Monitor', 'Ventilator', 'Defibrillator']),
            'model' => fake()->bothify('??-##'),
            'serial_number' => "SN-T$number",
            'manufacturer' => fake()->company(),
            'location' => 'Room '.fake()->numberBetween(1, 40),
            'importance' => Level::Medium,
            'status' => EquipmentStatus::Operational,
        ];
    }
}
