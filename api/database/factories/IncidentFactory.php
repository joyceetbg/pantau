<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-7 days', '-1 hour');

        return [
            'monitor_id' => Monitor::factory(),
            'started_at' => $start,
            'resolved_at' => (clone $start)->modify('+'.fake()->numberBetween(2, 45).' minutes'),
            'cause' => 'Status code 503, diharapkan 200',
        ];
    }

    public function ongoing(): static
    {
        return $this->state(['resolved_at' => null]);
    }
}
