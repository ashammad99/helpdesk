<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Issues human-readable ticket references (HD-2026-00042), sequential per year.
 *
 * The year's counter row is locked with SELECT ... FOR UPDATE while it is incremented, so concurrent
 * requests queue up instead of reading the same number. The row is created (insertOrIgnore) only
 * when it does not exist yet: running INSERT IGNORE against an existing row takes a shared lock,
 * and two transactions upgrading shared locks to FOR UPDATE deadlock each other on MySQL.
 *
 * Call it inside the transaction that inserts the ticket: if the insert fails, the number is rolled
 * back too and the sequence stays gap-free. Wrap that outer transaction with retry attempts
 * (deadlocks remain possible under load and Laravel only retries the outermost transaction).
 */
class TicketReferenceGenerator
{
    public const PREFIX = 'HD';

    /**
     * Attempts for the transaction when the generator is called outside another transaction.
     */
    public const TRANSACTION_ATTEMPTS = 3;

    public function next(CarbonInterface $at): string
    {
        $year = $at->year;

        $number = DB::transaction(function () use ($year): int {
            $current = $this->lockCounter($year);

            if ($current === null) {
                DB::table('ticket_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
                $current = (int) $this->lockCounter($year);
            }

            $next = $current + 1;

            DB::table('ticket_sequences')->where('year', $year)->update(['last_number' => $next]);

            return $next;
        }, self::TRANSACTION_ATTEMPTS);

        return sprintf('%s-%d-%05d', self::PREFIX, $year, $number);
    }

    private function lockCounter(int $year): ?int
    {
        $value = DB::table('ticket_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->value('last_number');

        return $value === null ? null : (int) $value;
    }
}
