<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketEvent;
use App\Enums\TicketPriority;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaCalculator;
use App\Services\TicketActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Changes a ticket's priority and recalculates its SLA deadline from the original creation time.
 */
class ChangeTicketPriority
{
    use LocksTicket;

    public function __construct(
        private readonly SlaCalculator $sla,
        private readonly TicketActivity $activity,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, Ticket $ticket, TicketPriority $priority): void
    {
        $this->withLockedTicket($ticket, function (Ticket $locked) use ($actor, $priority): void {
            Gate::forUser($actor)->authorize('changePriority', $locked);

            $from = $locked->priority;

            if ($from === $priority) {
                return;
            }

            $locked->priority = $priority;
            $this->sla->apply($locked);
            $locked->save();

            $this->activity->record($locked, TicketEvent::PriorityChanged, $actor, [
                'from' => $from->value,
                'to' => $priority->value,
            ]);
        });
    }
}
