<?php

use App\Models\Ticket;
use App\Models\User;

test('guests are redirected to the login page', function (string $route) {
    $ticket = Ticket::factory()->create();

    $this->get(route($route, ['ticket' => $ticket]))->assertRedirect(route('login'));
})->with(['tickets.index', 'tickets.create', 'tickets.show']);

test('a requester opens their own ticket by its reference', function () {
    $ticket = Ticket::factory()->create(['reference' => 'HD-2026-00042', 'subject' => 'Printer offline']);

    $this->actingAs($ticket->requester)
        ->get('/tickets/HD-2026-00042')
        ->assertOk()
        ->assertSee('Printer offline');
});

test("a requester who changes the URL to another user's ticket gets 403", function () {
    Ticket::factory()->create(['reference' => 'HD-2026-00041']);
    $mine = Ticket::factory()->create(['reference' => 'HD-2026-00042']);

    $this->actingAs($mine->requester)->get('/tickets/HD-2026-00042')->assertOk();
    $this->actingAs($mine->requester)->get('/tickets/HD-2026-00041')->assertForbidden();
});

test('staff can open any ticket', function (string $state) {
    $ticket = Ticket::factory()->create();

    $this->actingAs(User::factory()->{$state}()->create())->get(route('tickets.show', $ticket))->assertOk();
})->with(['agent', 'admin']);

test('unknown and deleted tickets return 404', function () {
    $ticket = Ticket::factory()->create();
    $ticket->delete();

    $this->actingAs($ticket->requester)->get('/tickets/HD-2026-99999')->assertNotFound();
    $this->actingAs($ticket->requester)->get(route('tickets.show', ['ticket' => $ticket->reference]))->assertNotFound();
});

test('a user without a role cannot use the ticket pages', function (string $route) {
    $this->actingAs(User::factory()->create())->get(route($route))->assertForbidden();
})->with(['tickets.index', 'tickets.create']);

test('ticket pages render in Arabic, right to left, by default', function () {
    $requester = User::factory()->requester()->create();

    $this->actingAs($requester)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee(__('tickets.index.heading', [], 'ar'));
});

test('the sidebar links to the ticket pages', function () {
    $this->actingAs(User::factory()->requester()->create())
        ->get(route('dashboard'))
        ->assertSee(route('tickets.index'))
        ->assertSee(route('tickets.create'));
});
