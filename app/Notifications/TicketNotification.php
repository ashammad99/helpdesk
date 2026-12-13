<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for ticket emails: queued, and only dispatched once the surrounding transaction commits,
 * so a rolled-back change never sends mail. Rendered in the recipient's locale
 * (User::preferredLocale()). Dropped if the ticket is deleted before the job runs.
 */
abstract class TicketNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    abstract public function toMail(User $notifiable): MailMessage;

    protected function message(User $notifiable, string $subject): MailMessage
    {
        return (new MailMessage)
            ->subject($subject)
            ->greeting(__('notifications.mail.greeting_name', ['name' => $this->plain($notifiable->name)]))
            ->action(__('notifications.mail.view_ticket'), $this->ticketUrl());
    }

    /**
     * The ticket page (Step 10 registers it as tickets/{ticket:reference}).
     */
    protected function ticketUrl(): string
    {
        return url('tickets/'.$this->ticket->reference);
    }

    /**
     * User-entered text (subjects, names) is rendered through Markdown: escape the characters
     * that would turn it into links, emphasis or HTML.
     */
    protected function plain(string $text): string
    {
        return addcslashes($text, '\\[]()*_`<>#!');
    }
}
