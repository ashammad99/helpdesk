<?php

namespace App\Actions\Users;

use App\Actions\Tickets\AssignTicket;
use App\Models\Ticket;
use App\Models\User;

/**
 * Returns a user's open tickets to the queue (unassigned), e.g. when they are deactivated or
 * stop being staff. Each release goes through AssignTicket, so it is authorized and logged.
 */
class ReleaseAssignedTickets
{
    public function __construct(private readonly AssignTicket $assignTicket) {}

    /**
     * @return int the number of tickets released
     */
    public function handle(User $admin, User $user): int
    {
        $tickets = Ticket::query()->active()->where('assignee_id', $user->id)->get();

        foreach ($tickets as $ticket) {
            $this->assignTicket->handle($admin, $ticket, null);
        }

        return $tickets->count();
    }
}
