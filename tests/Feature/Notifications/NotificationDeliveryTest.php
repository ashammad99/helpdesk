<?php

use App\Actions\Tickets\ChangeTicketStatus;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/*
 * End to end through the real queue (sync in tests) and the array mailer, without
 * Notification::fake(), which records notifications before any transaction commits.
 */

beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
    $this->ticket = Ticket::factory()->status(TicketStatus::InProgress)->assignedTo($this->agent)
        ->create(['reference' => 'HD-2026-00042']);
});

function sentMessages(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->all();
}

test('a committed change delivers one email to the requester', function () {
    app(ChangeTicketStatus::class)->handle($this->agent, $this->ticket, TicketStatus::Resolved);

    expect(sentMessages())->toHaveCount(1)
        ->and(sentMessages()[0]->getOriginalMessage()->getTo()[0]->getAddress())->toBe($this->ticket->requester->email)
        ->and(sentMessages()[0]->getOriginalMessage()->getSubject())->toStartWith('[HD-2026-00042]');
});

test('a rolled-back change sends no email', function () {
    try {
        DB::transaction(function () {
            app(ChangeTicketStatus::class)->handle($this->agent, $this->ticket, TicketStatus::Resolved);

            throw new RuntimeException('a later step failed');
        });
    } catch (RuntimeException) {
    }

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress)
        ->and(sentMessages())->toBe([]);
});
