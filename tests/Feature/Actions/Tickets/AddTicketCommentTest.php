<?php

use App\Actions\Tickets\AddTicketComment;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->travelTo('2026-03-01 10:00');
    $this->agent = User::factory()->agent()->create();
    $this->ticket = Ticket::factory()->status(TicketStatus::Open)->assignedTo($this->agent)->create();
});

test('the first public staff reply sets first_response_at, later ones do not', function () {
    app(AddTicketComment::class)->handle($this->agent, $this->ticket, '  Please restart the router. ');
    $this->travel(1)->hour();
    app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Any luck?');

    expect($this->ticket->fresh()->first_response_at?->toDateTimeString())->toBe('2026-03-01 10:00:00')
        ->and($this->ticket->comments()->oldest('id')->first()->body)->toBe('Please restart the router.');
});

test('internal notes and requester replies do not count as a first response', function () {
    app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Probably the VPN client.', internal: true);
    app(AddTicketComment::class)->handle($this->ticket->requester, $this->ticket, 'Still broken.');

    expect($this->ticket->fresh()->first_response_at)->toBeNull();
});

test('internal notes are hidden from the requester-visible comments', function () {
    app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Visible reply');
    app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Staff only', internal: true);

    expect($this->ticket->comments()->publicOnly()->pluck('body')->all())->toBe(['Visible reply']);
});

test('a requester reply on a pending_user ticket moves it back to in_progress', function () {
    $this->ticket->forceFill(['status' => TicketStatus::PendingUser])->save();

    app(AddTicketComment::class)->handle($this->ticket->requester, $this->ticket, 'Here is the screenshot.');

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress)
        ->and($this->ticket->activities()->sole()->causer?->is($this->ticket->requester))->toBeTrue();
});

test('a staff reply on a pending_user ticket keeps it pending', function () {
    $this->ticket->forceFill(['status' => TicketStatus::PendingUser])->save();

    app(AddTicketComment::class)->handle($this->agent, $this->ticket, 'Reminder: we need the screenshot.');

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::PendingUser);
});

test('a requester cannot add internal notes or comment on closed tickets', function () {
    $requester = $this->ticket->requester;
    $closed = Ticket::factory()->for($requester, 'requester')->closed()->create();

    expect(fn () => app(AddTicketComment::class)->handle($requester, $this->ticket, 'note', internal: true))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(AddTicketComment::class)->handle($requester, $closed, 'hello?'))
        ->toThrow(AuthorizationException::class);

    expect($this->ticket->comments()->count() + $closed->comments()->count())->toBe(0);
});

test('a requester cannot comment on another user\'s ticket', function () {
    expect(fn () => app(AddTicketComment::class)->handle(User::factory()->requester()->create(), $this->ticket, 'hi'))
        ->toThrow(AuthorizationException::class);
});
