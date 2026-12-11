<?php

namespace Database\Factories;

use App\Models\Monitor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->company(),
            'url' => fake()->url(),
            'method' => 'GET',
            'expected_status' => 200,
            'interval_minutes' => 5,
            'timeout_seconds' => 10,
            'is_active' => true,
            'is_public' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function public(): static
    {
        return $this->state(['is_public' => true]);
    }
}
