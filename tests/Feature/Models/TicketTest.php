<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;

test('an active ticket past its deadline is overdue', function () {
    $ticket = Ticket::factory()->overdue()->create();

    expect($ticket->isOverdue())->toBeTrue();
});

test('a resolved ticket is never overdue, even past its deadline', function () {
    $ticket = Ticket::factory()->resolved()->overdue()->create();

    expect($ticket->isOverdue())->toBeFalse();
});

test('the overdue scope returns only active tickets past their deadline', function () {
    $overdue = Ticket::factory()->status(TicketStatus::InProgress)->overdue()->create();
    Ticket::factory()->create();
    Ticket::factory()->closed()->overdue()->create();

    expect(Ticket::overdue()->pluck('id')->all())->toBe([$overdue->id]);
});

test('the active scope excludes resolved and closed tickets', function () {
    $pending = Ticket::factory()->status(TicketStatus::PendingUser)->create();
    Ticket::factory()->resolved()->create();
    Ticket::factory()->closed()->create();

    expect(Ticket::active()->pluck('id')->all())->toBe([$pending->id]);
});

test('workflow fields cannot be mass assigned', function () {
    $ticket = new Ticket([
        'subject' => 'Printer jam',
        'status' => TicketStatus::Closed,
        'reference' => 'HD-2026-00001',
        'requester_id' => 1,
        'assignee_id' => 2,
    ]);

    expect($ticket->getAttributes())->toBe(['subject' => 'Printer jam']);
});
