<?php

use App\Actions\Tickets\ChangeTicketPriority;
use App\Enums\TicketEvent;
use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    SlaPolicy::factory()->create(['priority' => TicketPriority::Medium, 'resolution_minutes' => 1440]);
    SlaPolicy::factory()->create(['priority' => TicketPriority::Critical, 'resolution_minutes' => 240]);
    $this->agent = User::factory()->agent()->create();
});

test('raising the priority recalculates the SLA deadline from creation time and logs it', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create(['created_at' => '2026-03-01 10:00']);
    $this->travelTo('2026-03-01 11:00');

    app(ChangeTicketPriority::class)->handle($this->agent, $ticket, TicketPriority::Critical);

    expect($ticket->priority)->toBe(TicketPriority::Critical)
        ->and($ticket->sla_due_at?->toDateTimeString())->toBe('2026-03-01 14:00:00');

    $entry = $ticket->activities()->sole();
    expect($entry->event)->toBe(TicketEvent::PriorityChanged->value)
        ->and($entry->properties->all())->toBe(['from' => 'medium', 'to' => 'critical']);
});

test('setting the same priority does nothing', function () {
    $ticket = Ticket::factory()->create();

    app(ChangeTicketPriority::class)->handle($this->agent, $ticket, TicketPriority::Medium);

    expect($ticket->activities()->count())->toBe(0);
});

test('a requester cannot change the priority of their own ticket', function () {
    $ticket = Ticket::factory()->create();

    expect(fn () => app(ChangeTicketPriority::class)->handle($ticket->requester, $ticket, TicketPriority::Critical))
        ->toThrow(AuthorizationException::class);

    expect($ticket->fresh()->priority)->toBe(TicketPriority::Medium);
});
