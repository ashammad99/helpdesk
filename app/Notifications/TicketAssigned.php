<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells an agent a ticket was assigned to them by someone else.
 */
class TicketAssigned extends TicketNotification
{
    public function __construct(Ticket $ticket, public User $assignedBy)
    {
        parent::__construct($ticket);
    }

    public function toMail(User $notifiable): MailMessage
    {
        return $this->message($notifiable, __('notifications.assigned.subject', [
            'reference' => $this->ticket->reference,
        ]))->line(__('notifications.assigned.line', [
            'actor' => $this->plain($this->assignedBy->name),
            'subject' => $this->plain($this->ticket->subject),
        ]))->line(__('notifications.assigned.details', [
            'priority' => $this->ticket->priority->label(),
            'due' => $this->ticket->sla_due_at?->isoFormat('LLL')
                ?? __('notifications.assigned.due_none'),
        ]));
    }
}
