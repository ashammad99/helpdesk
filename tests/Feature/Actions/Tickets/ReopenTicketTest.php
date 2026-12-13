<?php

use App\Actions\Tickets\ReopenTicket;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

test('a requester reopens their resolved ticket', function () {
    $ticket = Ticket::factory()->resolved()->create();

    app(ReopenTicket::class)->handle($ticket->requester, $ticket);

    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->resolved_at)->toBeNull()
        ->and($ticket->activities()->sole()->causer?->is($ticket->requester))->toBeTrue();
});

test('a closed ticket cannot be reopened', function () {
    $ticket = Ticket::factory()->closed()->create();

    expect(fn () => app(ReopenTicket::class)->handle($ticket->requester, $ticket))
        ->toThrow(AuthorizationException::class);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Closed);
});

test("a requester cannot reopen someone else's ticket", function () {
    $ticket = Ticket::factory()->resolved()->create();

    expect(fn () => app(ReopenTicket::class)->handle(User::factory()->requester()->create(), $ticket))
        ->toThrow(AuthorizationException::class);
});
