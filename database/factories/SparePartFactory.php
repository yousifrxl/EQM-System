<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SparePartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'part_number' => 'P-'.fake()->unique()->numberBetween(1, 9_999_999),
            'name' => fake()->words(2, true),
            'quantity_in_stock' => 10,
            'reorder_level' => 2,
            'unit_cost' => 20,
        ];
    }
}
