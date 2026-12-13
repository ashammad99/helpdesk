<?php

use App\Actions\Tickets\AssignTicket;
use App\Enums\TicketEvent;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
});

test('an agent picks up a new ticket, which opens it', function () {
    $ticket = Ticket::factory()->create();

    app(AssignTicket::class)->handle($this->agent, $ticket, $this->agent);

    expect($ticket->assignee_id)->toBe($this->agent->id)
        ->and($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->activities()->pluck('event')->all())->toBe([TicketEvent::Assigned->value, TicketEvent::StatusChanged->value]);

    $assigned = $ticket->activities()->where('event', TicketEvent::Assigned->value)->sole();
    expect($assigned->properties->all())->toBe(['from' => null, 'to' => $this->agent->id]);
});

test('assigning a ticket that is already in progress keeps its status', function () {
    $ticket = Ticket::factory()->status(TicketStatus::InProgress)->create();

    app(AssignTicket::class)->handle($this->agent, $ticket, $this->agent);

    expect($ticket->status)->toBe(TicketStatus::InProgress);
});

test('an agent can release their own ticket', function () {
    $ticket = Ticket::factory()->status(TicketStatus::Open)->assignedTo($this->agent)->create();

    app(AssignTicket::class)->handle($this->agent, $ticket, null);

    expect($ticket->fresh()->assignee_id)->toBeNull();
});

test('only an admin can take a ticket away from another agent', function () {
    $other = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($other)->create();

    expect(fn () => app(AssignTicket::class)->handle($this->agent, $ticket, $this->agent))
        ->toThrow(AuthorizationException::class);
    expect($ticket->fresh()->assignee_id)->toBe($other->id);

    app(AssignTicket::class)->handle(User::factory()->admin()->create(), $ticket, $this->agent);
    expect($ticket->fresh()->assignee_id)->toBe($this->agent->id);
});

test('tickets can only be assigned to active staff', function (User $assignee) {
    $ticket = Ticket::factory()->create();

    expect(fn () => app(AssignTicket::class)->handle(User::factory()->admin()->create(), $ticket, $assignee))
        ->toThrow(ValidationException::class);

    expect($ticket->fresh()->assignee_id)->toBeNull();
})->with([
    'a requester' => fn () => User::factory()->requester()->create(),
    'a deactivated agent' => fn () => User::factory()->agent()->inactive()->create(),
]);
