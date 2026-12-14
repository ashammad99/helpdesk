<?php

use App\Actions\Tickets\AssignTicket;
use App\Actions\Tickets\ChangeTicketPriority;
use App\Actions\Tickets\ChangeTicketStatus;
use App\Actions\Tickets\CreateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\User;
use App\Services\TicketTimeline;

beforeEach(function () {
    app()->setLocale('en');
});

test('the timeline describes every change with who made it, oldest first', function () {
    $requester = User::factory()->requester()->create(['name' => 'Noura']);
    $agent = User::factory()->agent()->create(['name' => 'Sara']);
    $admin = User::factory()->admin()->create(['name' => 'Omar']);

    $ticket = app(CreateTicket::class)->handle($requester, 'VPN', 'Drops');
    app(AssignTicket::class)->handle($agent, $ticket, $agent);
    app(ChangeTicketPriority::class)->handle($agent, $ticket, TicketPriority::High);
    app(AssignTicket::class)->handle($admin, $ticket, null);

    $entries = app(TicketTimeline::class)->for($ticket);

    expect(array_map(fn (array $entry) => [$entry['actor'], $entry['description']], $entries))->toBe([
        ['Noura', 'Ticket created'],
        ['Sara', 'Assigned to Sara'],
        ['Sara', 'Status changed from "New" to "Open"'],
        ['Sara', 'Priority changed from "Medium" to "High"'],
        ['Omar', 'Unassigned (was Sara)'],
    ]);
});

test('system changes are attributed to the system', function () {
    $requester = User::factory()->requester()->create();
    $ticket = app(CreateTicket::class)->handle($requester, 'VPN', 'Drops');
    app(ChangeTicketStatus::class)->handle(User::factory()->admin()->create(), $ticket, TicketStatus::Resolved);
    $this->travel(8)->days();

    $this->artisan('tickets:auto-close')->assertSuccessful();

    $last = collect(app(TicketTimeline::class)->for($ticket))->last();
    expect($last['actor'])->toBe('System')
        ->and($last['description'])->toBe('Closed automatically after 7 days resolved');
});

test('the timeline follows the reader\'s language', function () {
    $ticket = app(CreateTicket::class)->handle(User::factory()->requester()->create(), 'VPN', 'Drops');
    app()->setLocale('ar');

    expect(app(TicketTimeline::class)->for($ticket)[0]['description'])->toBe('تم إنشاء التذكرة');
});
