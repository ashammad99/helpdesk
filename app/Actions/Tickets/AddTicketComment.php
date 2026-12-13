<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Services\TicketNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Adds a public comment or an internal note to a ticket.
 *
 * - The first public reply by staff (other than the requester) sets first_response_at.
 * - A public reply by the requester on a "pending_user" ticket moves it back to "in_progress".
 */
class AddTicketComment
{
    use LocksTicket;

    public function __construct(
        private readonly ChangeTicketStatus $statuses,
        private readonly StoreAttachments $attachments,
        private readonly TicketNotifier $notifier,
    ) {}

    /**
     * Attachments on an internal note are as private as the note.
     *
     * @param  array<array-key, UploadedFile>  $attachments
     *
     * @throws AuthorizationException
     */
    public function handle(User $author, Ticket $ticket, string $body, bool $internal = false, array $attachments = []): TicketComment
    {
        return $this->withLockedTicket($ticket, function (Ticket $locked) use ($author, $body, $internal, $attachments): TicketComment {
            Gate::forUser($author)->authorize($internal ? 'addInternalNote' : 'comment', $locked);

            $comment = new TicketComment(['body' => trim($body)]);
            $comment->forceFill([
                'ticket_id' => $locked->id,
                'user_id' => $author->id,
                'is_internal' => $internal,
            ])->save();

            $this->attachments->handle($author, $comment, $attachments);
            $this->notifier->commented($locked, $comment);

            if ($internal) {
                return $comment;
            }

            $byRequester = $author->id === $locked->requester_id;

            if (! $byRequester && $author->isStaff() && $locked->first_response_at === null) {
                $locked->forceFill(['first_response_at' => $comment->created_at])->save();
            }

            if ($byRequester && $locked->status === TicketStatus::PendingUser) {
                $this->statuses->transition($locked, TicketStatus::InProgress, $author);
            }

            return $comment;
        });
    }
}
