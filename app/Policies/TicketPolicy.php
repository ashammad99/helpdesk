<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

/**
 * Who can see and work a ticket.
 *
 * - Requesters see only their own tickets, comment on them and reopen them once resolved.
 * - Agents see every ticket but work (status, priority, assignment, comments, internal notes)
 *   only tickets that are unassigned or assigned to them.
 * - Admins work any ticket, including one assigned to another agent.
 * - Closed tickets are read-only for everyone; deactivated users can do nothing.
 */
class TicketPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    public function viewAny(User $user): bool
    {
        return $user->primaryRole() !== null;
    }

    /**
     * The staff queue of every ticket (requesters use their own list).
     */
    public function viewQueue(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isStaff() || $this->isRequesterOf($user, $ticket);
    }

    public function create(User $user): bool
    {
        return $user->primaryRole() !== null;
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $this->canWork($user, $ticket);
    }

    public function changePriority(User $user, Ticket $ticket): bool
    {
        return $this->canWork($user, $ticket);
    }

    /**
     * Pick up, hand off or release a ticket. Taking a ticket away from another agent is admin-only,
     * because canWork() denies agents on tickets assigned to someone else.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->canWork($user, $ticket);
    }

    /**
     * Add a public comment (visible to the requester).
     */
    public function comment(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        return $this->isRequesterOf($user, $ticket) || $this->canWork($user, $ticket);
    }

    public function addInternalNote(User $user, Ticket $ticket): bool
    {
        return $this->canWork($user, $ticket);
    }

    /**
     * Internal notes are staff-only, even for a staff member who raised the ticket.
     */
    public function viewInternalNotes(User $user, Ticket $ticket): bool
    {
        return $user->isStaff();
    }

    /**
     * A requester may reopen their own resolved ticket (not a closed one). Staff reopen through changeStatus.
     */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $this->isRequesterOf($user, $ticket)
            && $ticket->status === TicketStatus::Resolved;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    /**
     * Tickets are only soft-deleted, so their history stays auditable.
     */
    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    private function canWork(User $user, Ticket $ticket): bool
    {
        if ($ticket->status === TicketStatus::Closed) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isAgent()
            && ($ticket->assignee_id === null || $ticket->assignee_id === $user->id);
    }

    private function isRequesterOf(User $user, Ticket $ticket): bool
    {
        return $ticket->requester_id === $user->id;
    }
}
