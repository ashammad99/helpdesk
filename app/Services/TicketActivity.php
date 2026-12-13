<?php

namespace App\Services;

use App\Enums\TicketEvent;
use App\Models\Ticket;
use App\Models\User;

/**
 * Writes the ticket audit trail. The causer is always explicit: a user, or none for system
 * processes such as auto-close (never the ambient auth user, which may not be the actor).
 */
class TicketActivity
{
    public const LOG_NAME = 'ticket';

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(Ticket $ticket, TicketEvent $event, ?User $causer, array $properties = []): void
    {
        $logger = activity(self::LOG_NAME)
            ->performedOn($ticket)
            ->event($event->value)
            ->withProperties($properties);

        $causer === null ? $logger->causedByAnonymous() : $logger->causedBy($causer);

        $logger->log($event->value);
    }
}
