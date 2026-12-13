<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function () {
    $this->travelTo('2026-03-10 02:00');
});

test('tickets resolved for 7 days or more are closed by the system', function () {
    $stale = Ticket::factory()->resolved()->create(['resolved_at' => '2026-03-03 02:00']);
    $recent = Ticket::factory()->resolved()->create(['resolved_at' => '2026-03-03 02:01']);
    $active = Ticket::factory()->status(TicketStatus::Open)->create();

    $this->artisan('tickets:auto-close')
        ->expectsOutputToContain(__('tickets.auto_close.done', ['count' => 1]))
        ->assertSuccessful();

    expect($stale->fresh()->status)->toBe(TicketStatus::Closed)
        ->and($stale->fresh()->closed_at?->toDateTimeString())->toBe('2026-03-10 02:00:00')
        ->and($recent->fresh()->status)->toBe(TicketStatus::Resolved)
        ->and($active->fresh()->status)->toBe(TicketStatus::Open);

    $entry = $stale->activities()->sole();
    expect($entry->causer_id)->toBeNull()
        ->and($entry->properties->all())->toMatchArray(['from' => 'resolved', 'to' => 'closed', 'automatic' => true]);
});

test('the number of days can be changed', function () {
    $ticket = Ticket::factory()->resolved()->create(['resolved_at' => '2026-03-08 00:00']);

    $this->artisan('tickets:auto-close', ['--days' => 2])->assertSuccessful();

    expect($ticket->fresh()->status)->toBe(TicketStatus::Closed);
});

test('a number of days below 1 is rejected', function () {
    $ticket = Ticket::factory()->resolved()->create(['resolved_at' => '2026-03-01 00:00']);

    $this->artisan('tickets:auto-close', ['--days' => 0])->assertFailed();

    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved);
});

test('the command is scheduled daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command ?? '', 'tickets:auto-close'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 2 * * *');
});
