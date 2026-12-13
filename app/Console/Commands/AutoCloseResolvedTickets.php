<?php

namespace App\Console\Commands;

use App\Actions\Tickets\CloseStaleResolvedTickets;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close {--days=7 : Close tickets resolved at least this many days ago}')]
#[Description('Close tickets that have stayed resolved for the given number of days')]
class AutoCloseResolvedTickets extends Command
{
    public function handle(CloseStaleResolvedTickets $closeStale): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->components->error(__('tickets.auto_close.invalid_days'));

            return self::INVALID;
        }

        $this->components->info(__('tickets.auto_close.done', ['count' => $closeStale->handle($days)]));

        return self::SUCCESS;
    }
}
