<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Works out SLA deadlines from the policy for a ticket's priority.
 *
 * Phase 1 uses a 24/7 clock: deadlines are the creation time plus the policy's minutes, including
 * nights and weekends. (Business hours and pausing while waiting for the user are on the roadmap.)
 * Deadlines are always measured from when the ticket was created, so changing the priority moves
 * the deadline rather than restarting the clock.
 */
class SlaCalculator
{
    /**
     * When the ticket must be resolved, or null if no policy exists for the priority.
     */
    public function resolutionDueAt(TicketPriority $priority, CarbonInterface $createdAt): ?CarbonImmutable
    {
        $policy = SlaPolicy::forPriority($priority);

        return $policy === null
            ? null
            : CarbonImmutable::instance($createdAt)->addMinutes($policy->resolution_minutes);
    }

    /**
     * When the first agent response is due, or null if no policy exists for the priority.
     */
    public function responseDueAt(TicketPriority $priority, CarbonInterface $createdAt): ?CarbonImmutable
    {
        $policy = SlaPolicy::forPriority($priority);

        return $policy === null
            ? null
            : CarbonImmutable::instance($createdAt)->addMinutes($policy->response_minutes);
    }

    /**
     * Set the ticket's sla_due_at from its current priority and creation time (not saved).
     */
    public function apply(Ticket $ticket): void
    {
        $createdAt = $ticket->created_at ?? now();

        $ticket->sla_due_at = $this->resolutionDueAt($ticket->priority, $createdAt);
    }
}
