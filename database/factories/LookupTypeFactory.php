<?php

namespace Database\Factories;

use App\Models\LookupType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LookupType>
 */
class LookupTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type_group' => fake()->randomElement(['location', 'department']),
            'type_name' => fake()->unique()->words(2, true),
        ];
    }
}
