<?php

namespace App\Notifications;

use App\Actions\Tickets\CloseStaleResolvedTickets;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the requester their ticket moved to another status.
 */
class TicketStatusChanged extends TicketNotification
{
    public function __construct(
        Ticket $ticket,
        public TicketStatus $from,
        public TicketStatus $to,
        public bool $automatic = false,
    ) {
        parent::__construct($ticket);
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = $this->message($notifiable, __('notifications.status_changed.subject', [
            'reference' => $this->ticket->reference,
            'status' => $this->to->label(),
        ]))->line(__('notifications.status_changed.line', [
            'subject' => $this->plain($this->ticket->subject),
            'from' => $this->from->label(),
            'to' => $this->to->label(),
        ]));

        if ($this->to === TicketStatus::Resolved) {
            $message->line(__('notifications.status_changed.resolved_hint', ['days' => CloseStaleResolvedTickets::DEFAULT_DAYS]));
        }

        if ($this->automatic) {
            $message->line(__('notifications.status_changed.closed_automatically', ['days' => CloseStaleResolvedTickets::DEFAULT_DAYS]));
        }

        return $message;
    }
}
