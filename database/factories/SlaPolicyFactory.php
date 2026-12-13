<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlaPolicy>
 */
class SlaPolicyFactory extends Factory
{
    /**
     * Priority is unique per policy, so tests should pass the priority they need.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'priority' => TicketPriority::Medium,
            'response_minutes' => 240,
            'resolution_minutes' => 1440,
        ];
    }
}
