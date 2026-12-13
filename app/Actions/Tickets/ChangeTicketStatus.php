<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketEvent;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketActivity;
use App\Services\TicketNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Moves a ticket through its workflow (TicketStatus::allowedTransitions()) and keeps the
 * resolved_at / closed_at timestamps in step with the status.
 */
class ChangeTicketStatus
{
    use LocksTicket;

    public function __construct(
        private readonly TicketActivity $activity,
        private readonly TicketNotifier $notifier,
    ) {}

    /**
     * @throws AuthorizationException
     * @throws InvalidStatusTransition
     */
    public function handle(User $actor, Ticket $ticket, TicketStatus $to): void
    {
        $this->withLockedTicket($ticket, function (Ticket $locked) use ($actor, $to): void {
            Gate::forUser($actor)->authorize('changeStatus', $locked);

            $this->transition($locked, $to, $actor);
        });
    }

    /**
     * Applies a transition WITHOUT authorization: only for callers that have already authorized
     * the actor (reopen, requester replies) or system processes (auto-close, $causer null).
     * Call it on a locked ticket inside a transaction.
     *
     * @param  array<string, mixed>  $context  extra properties for the audit entry
     *
     * @throws InvalidStatusTransition
     */
    public function transition(Ticket $ticket, TicketStatus $to, ?User $causer, array $context = []): void
    {
        $from = $ticket->status;
        $from->ensureCanTransitionTo($to);

        $ticket->status = $to;

        match ($to) {
            TicketStatus::Resolved => $ticket->forceFill(['resolved_at' => now(), 'closed_at' => null]),
            TicketStatus::Closed => $ticket->forceFill(['closed_at' => now()]),
            default => $ticket->forceFill(['resolved_at' => null, 'closed_at' => null]),
        };

        $ticket->save();

        $this->activity->record($ticket, TicketEvent::StatusChanged, $causer, [
            'from' => $from->value,
            'to' => $to->value,
        ] + $context);

        $this->notifier->statusChanged($ticket, $from, $to, $causer, automatic: (bool) ($context['automatic'] ?? false));
    }
}
