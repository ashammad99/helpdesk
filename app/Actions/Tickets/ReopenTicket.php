<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * A requester reopens their own resolved ticket (closed tickets stay closed).
 */
class ReopenTicket
{
    use LocksTicket;

    public function __construct(private readonly ChangeTicketStatus $statuses) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $requester, Ticket $ticket): void
    {
        $this->withLockedTicket($ticket, function (Ticket $locked) use ($requester): void {
            Gate::forUser($requester)->authorize('reopen', $locked);

            $this->statuses->transition($locked, TicketStatus::Open, $requester);
        });
    }
}
