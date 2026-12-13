<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketEvent;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketActivity;
use App\Services\TicketNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Assigns a ticket to an active agent or admin, or releases it (null).
 * Assigning a "new" ticket also opens it: someone now owns it.
 */
class AssignTicket
{
    use LocksTicket;

    public function __construct(
        private readonly ChangeTicketStatus $statuses,
        private readonly TicketActivity $activity,
        private readonly TicketNotifier $notifier,
    ) {}

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $actor, Ticket $ticket, ?User $assignee): void
    {
        if ($assignee !== null && (! $assignee->is_active || ! $assignee->isStaff())) {
            throw ValidationException::withMessages([
                'assignee' => __('tickets.errors.invalid_assignee'),
            ]);
        }

        $this->withLockedTicket($ticket, function (Ticket $locked) use ($actor, $assignee): void {
            Gate::forUser($actor)->authorize('assign', $locked);

            $from = $locked->assignee_id;

            if ($from === $assignee?->id) {
                return;
            }

            $locked->forceFill(['assignee_id' => $assignee?->id])->save();

            $this->activity->record($locked, TicketEvent::Assigned, $actor, [
                'from' => $from,
                'to' => $assignee?->id,
            ]);

            if ($assignee !== null) {
                $this->notifier->assigned($locked, $assignee, $actor);
            }

            if ($assignee !== null && $locked->status === TicketStatus::New) {
                $this->statuses->transition($locked, TicketStatus::Open, $actor);
            }
        });
    }
}
