<?php

namespace App\Actions\Tickets;

use App\Enums\TicketEvent;
use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\SlaCalculator;
use App\Services\TicketActivity;
use App\Services\TicketReferenceGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Opens a new ticket for a requester.
 *
 * Requesters do not choose a priority: it comes from the category's default (medium without one),
 * and agents can change it later. Reference and SLA deadline are issued in the same transaction
 * as the insert.
 */
class CreateTicket
{
    public function __construct(
        private readonly TicketReferenceGenerator $references,
        private readonly SlaCalculator $sla,
        private readonly TicketActivity $activity,
        private readonly StoreAttachments $attachments,
    ) {}

    /**
     * @param  array<array-key, UploadedFile>  $attachments
     */
    public function handle(
        User $requester,
        string $subject,
        string $description,
        ?Category $category = null,
        TicketSource $source = TicketSource::Web,
        array $attachments = [],
    ): Ticket {
        return DB::transaction(function () use ($requester, $subject, $description, $category, $source, $attachments): Ticket {
            $now = now();

            $ticket = new Ticket([
                'subject' => trim($subject),
                'description' => trim($description),
                'category_id' => $category?->id,
            ]);

            $ticket->forceFill([
                'reference' => $this->references->next($now),
                'status' => TicketStatus::New,
                'priority' => $category->default_priority ?? TicketPriority::Medium,
                'source' => $source,
                'requester_id' => $requester->id,
                'created_at' => $now,
            ]);

            $this->sla->apply($ticket);
            $ticket->save();

            $this->activity->record($ticket, TicketEvent::Created, $requester, [
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
            ]);

            $this->attachments->handle($requester, $ticket, $attachments);

            return $ticket;
        }, TicketReferenceGenerator::TRANSACTION_ATTEMPTS);
    }
}
