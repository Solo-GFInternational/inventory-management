<?php

namespace Database\Factories;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $purchasedAt = fake()->dateTimeBetween('-4 years', '-1 month');

        return [
            'category_id' => Category::factory(),
            'name' => fake()->words(3, true),
            'manufacturer' => fake()->company(),
            'model' => strtoupper(fake()->bothify('??-####')),
            'serial_number' => strtoupper(fake()->unique()->bothify('??########')),
            'status' => AssetStatus::Available,
            'condition' => AssetCondition::Good,
            'location' => fake()->randomElement(['Head Office - Level 1', 'Head Office - Level 2', 'Server Room', 'IT Store Room']),
            'purchased_at' => $purchasedAt,
            'purchase_cost' => fake()->randomFloat(2, 50, 5000),
            'warranty_expires_at' => (clone $purchasedAt)->modify('+3 years'),
            'specifications' => null,
            'notes' => null,
        ];
    }

    public function status(AssetStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
