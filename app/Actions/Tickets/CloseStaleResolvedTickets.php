<?php

namespace App\Actions\Tickets;

use App\Actions\Tickets\Concerns\LocksTicket;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

/**
 * Closes tickets that have stayed resolved for the given number of days (system action, no causer).
 */
class CloseStaleResolvedTickets
{
    use LocksTicket;

    public const DEFAULT_DAYS = 7;

    public function __construct(private readonly ChangeTicketStatus $statuses) {}

    /**
     * @return int the number of tickets closed
     */
    public function handle(int $days = self::DEFAULT_DAYS): int
    {
        $cutoff = now()->subDays($days);
        $closed = 0;

        Ticket::query()
            ->where('status', TicketStatus::Resolved)
            ->where('resolved_at', '<=', $cutoff)
            ->select('id')
            ->chunkById(100, function (Collection $tickets) use ($cutoff, $days, &$closed): void {
                foreach ($tickets as $ticket) {
                    $closed += $this->withLockedTicket($ticket, function (Ticket $locked) use ($cutoff, $days): int {
                        // Re-check under the lock: the requester may have reopened it meanwhile.
                        if ($locked->status !== TicketStatus::Resolved || $locked->resolved_at?->greaterThan($cutoff)) {
                            return 0;
                        }

                        $this->statuses->transition($locked, TicketStatus::Closed, null, ['automatic' => true, 'after_days' => $days]);

                        return 1;
                    });
                }
            });

        return $closed;
    }
}
