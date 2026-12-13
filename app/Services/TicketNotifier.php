<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\TicketAssigned;
use App\Notifications\TicketCommented;
use App\Notifications\TicketNotification;
use App\Notifications\TicketStatusChanged;

/**
 * Who gets an email for what. Nobody is emailed about their own action, deactivated users are
 * never emailed, and internal notes never trigger a requester email.
 */
class TicketNotifier
{
    public function statusChanged(Ticket $ticket, TicketStatus $from, TicketStatus $to, ?User $causer, bool $automatic = false): void
    {
        $this->send($ticket->requester, $causer, new TicketStatusChanged($ticket, $from, $to, $automatic));
    }

    public function commented(Ticket $ticket, TicketComment $comment): void
    {
        if ($comment->is_internal) {
            return;
        }

        $this->send($ticket->requester, $comment->author, new TicketCommented($ticket, $comment));
    }

    public function assigned(Ticket $ticket, User $assignee, User $actor): void
    {
        $this->send($assignee, $actor, new TicketAssigned($ticket, $actor));
    }

    private function send(User $recipient, ?User $actor, TicketNotification $notification): void
    {
        if (! $recipient->is_active || $recipient->is($actor)) {
            return;
        }

        $recipient->notify($notification);
    }
}
