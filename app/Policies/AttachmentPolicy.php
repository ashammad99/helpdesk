<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;

/**
 * An attachment is visible to whoever can see its ticket; one on an internal note only to
 * those who can read internal notes. Attachments of deleted tickets are not served.
 */
class AttachmentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function view(User $user, Attachment $attachment): bool
    {
        $attachable = $attachment->attachable;

        if ($attachable instanceof Ticket) {
            return $user->can('view', $attachable);
        }

        if (! $attachable instanceof TicketComment) {
            return false;
        }

        $ticket = $attachable->ticket()->first();

        if ($ticket === null) {
            return false;
        }

        if ($attachable->is_internal && ! $user->can('viewInternalNotes', $ticket)) {
            return false;
        }

        return $user->can('view', $ticket);
    }
}
