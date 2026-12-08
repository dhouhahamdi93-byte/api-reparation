<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Repair>
 */
class RepairFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'device' => fake()->randomElement([
                'iPhone 13',
                'MacBook Pro',
                'PlayStation 5',
                'Samsung Galaxy S22',
                'Dell XPS 13',
            ]),
            'price' => fake()->randomFloat(2, 20, 500),
            'status' => fake()->randomElement(['pending', 'in_progress', 'completed']),
            'is_available' => fake()->boolean(),
        ];
    }

    /**
     * Indicate that the repair is available.
     */
    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'is_available' => true,
        ]);
    }

    /**
     * Indicate that the repair is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'is_available' => false,
        ]);
    }
}
