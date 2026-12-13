<?php

namespace App\Actions\Tickets\Concerns;

use App\Models\Ticket;
use Closure;
use Illuminate\Support\Facades\DB;

trait LocksTicket
{
    /**
     * Runs the callback in a transaction on a row-locked, freshly read copy of the ticket, so
     * authorization and transition checks never run against stale state (e.g. two agents acting
     * at once). The caller's instance is synced with the result afterwards.
     *
     * @template TResult
     *
     * @param  Closure(Ticket): TResult  $callback
     * @return TResult
     */
    protected function withLockedTicket(Ticket $ticket, Closure $callback): mixed
    {
        return DB::transaction(function () use ($ticket, $callback): mixed {
            $locked = Ticket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();

            $result = $callback($locked);

            $ticket->setRawAttributes($locked->getAttributes(), true);
            $ticket->unsetRelations();

            return $result;
        });
    }
}
