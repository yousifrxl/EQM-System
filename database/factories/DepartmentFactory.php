<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Department '.fake()->unique()->numberBetween(1, 1_000_000),
            'location' => 'Floor '.fake()->numberBetween(0, 6),
        ];
    }
}
