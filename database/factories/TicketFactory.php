<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Builds tickets directly, without the CreateTicket action, so tests can set up any state.
 * References use a high, factory-only range so they never clash with generated ones.
 *
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => sprintf('HD-%d-%05d', now()->year, fake()->unique()->numberBetween(90_000, 99_999)),
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'status' => TicketStatus::New,
            'priority' => TicketPriority::Medium,
            'source' => TicketSource::Web,
            'category_id' => null,
            'requester_id' => User::factory()->requester(),
            'assignee_id' => null,
            'sla_due_at' => now()->addDay(),
        ];
    }

    public function status(TicketStatus $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'resolved_at' => in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true) ? now() : null,
            'closed_at' => $status === TicketStatus::Closed ? now() : null,
        ]);
    }

    public function resolved(): static
    {
        return $this->status(TicketStatus::Resolved);
    }

    public function closed(): static
    {
        return $this->status(TicketStatus::Closed);
    }

    public function priority(TicketPriority $priority): static
    {
        return $this->state(fn (array $attributes) => ['priority' => $priority]);
    }

    public function assignedTo(User $agent): static
    {
        return $this->state(fn (array $attributes) => ['assignee_id' => $agent->id]);
    }

    /**
     * An active ticket whose resolution deadline has already passed.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => ['sla_due_at' => now()->subHour()]);
    }
}
