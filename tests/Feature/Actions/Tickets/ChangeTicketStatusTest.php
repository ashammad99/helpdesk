<?php

use App\Actions\Tickets\ChangeTicketStatus;
use App\Enums\TicketEvent;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->travelTo('2026-03-01 10:00');
    $this->agent = User::factory()->agent()->create();
});

test('resolving sets resolved_at and records the change in the timeline', function () {
    $ticket = Ticket::factory()->status(TicketStatus::InProgress)->assignedTo($this->agent)->create();

    app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Resolved);

    expect($ticket->status)->toBe(TicketStatus::Resolved)
        ->and($ticket->resolved_at?->toDateTimeString())->toBe('2026-03-01 10:00:00')
        ->and($ticket->closed_at)->toBeNull();

    $entry = $ticket->activities()->sole();
    expect($entry->event)->toBe(TicketEvent::StatusChanged->value)
        ->and($entry->causer?->is($this->agent))->toBeTrue()
        ->and($entry->properties->only(['from', 'to'])->all())->toBe(['from' => 'in_progress', 'to' => 'resolved']);
});

test('closing keeps resolved_at and sets closed_at', function () {
    $ticket = Ticket::factory()->assignedTo($this->agent)->create();
    app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Resolved);
    $this->travel(2)->hours();

    app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Closed);

    expect($ticket->fresh()->resolved_at?->toDateTimeString())->toBe('2026-03-01 10:00:00')
        ->and($ticket->fresh()->closed_at?->toDateTimeString())->toBe('2026-03-01 12:00:00');
});

test('reopening a resolved ticket clears resolved_at', function () {
    $ticket = Ticket::factory()->resolved()->assignedTo($this->agent)->create();

    app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Open);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->fresh()->resolved_at)->toBeNull();
});

test('an invalid transition is rejected and changes nothing', function () {
    $ticket = Ticket::factory()->status(TicketStatus::Open)->assignedTo($this->agent)->create();

    expect(fn () => app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Closed))
        ->toThrow(InvalidStatusTransition::class);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Open)
        ->and($ticket->activities()->count())->toBe(0);
});

test("an agent cannot change the status of another agent's ticket", function () {
    $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();

    expect(fn () => app(ChangeTicketStatus::class)->handle($this->agent, $ticket, TicketStatus::Open))
        ->toThrow(AuthorizationException::class);

    expect($ticket->fresh()->status)->toBe(TicketStatus::New);
});

test('authorization uses the current assignee, not a stale copy of the ticket', function () {
    $ticket = Ticket::factory()->create();
    $stale = Ticket::find($ticket->id);
    $ticket->forceFill(['assignee_id' => User::factory()->agent()->create()->id])->save();

    expect(fn () => app(ChangeTicketStatus::class)->handle($this->agent, $stale, TicketStatus::Open))
        ->toThrow(AuthorizationException::class);
});
