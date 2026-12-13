<?php

namespace App\Exceptions;

use App\Enums\TicketStatus;
use DomainException;

/**
 * Thrown when a ticket is asked to move between two statuses the workflow does not connect.
 */
class InvalidStatusTransition extends DomainException
{
    public function __construct(
        public readonly TicketStatus $from,
        public readonly TicketStatus $to,
    ) {
        parent::__construct(trans('tickets.errors.invalid_transition', [
            'from' => $from->label(),
            'to' => $to->label(),
        ]));
    }

    public static function between(TicketStatus $from, TicketStatus $to): self
    {
        return new self($from, $to);
    }
}
