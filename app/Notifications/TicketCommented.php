<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Tells the requester about a new public reply. The reply text itself is not copied into the
 * email: the requester reads it on the ticket page, behind the access checks.
 */
class TicketCommented extends TicketNotification
{
    public function __construct(Ticket $ticket, public TicketComment $comment)
    {
        parent::__construct($ticket);
    }

    public function toMail(User $notifiable): MailMessage
    {
        return $this->message($notifiable, __('notifications.commented.subject', [
            'reference' => $this->ticket->reference,
        ]))->line(__('notifications.commented.line', [
            'author' => $this->plain($this->comment->author->name),
            'subject' => $this->plain($this->ticket->subject),
        ]));
    }
}
