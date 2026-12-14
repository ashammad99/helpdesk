<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
});

test('only staff can open the queue', function () {
    $this->get(route('tickets.queue'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->requester()->create())->get(route('tickets.queue'))->assertForbidden();
    $this->actingAs($this->agent)->get(route('tickets.queue'))->assertOk();
    $this->actingAs(User::factory()->admin()->create())->get(route('tickets.queue'))->assertOk();
});

test('the queue lists tickets from every requester', function () {
    Ticket::factory()->create(['subject' => 'Laptop will not boot']);
    Ticket::factory()->create(['subject' => 'Shared drive is full']);

    $this->actingAs($this->agent);

    Livewire::test('pages::tickets.queue')
        ->assertSee('Laptop will not boot')
        ->assertSee('Shared drive is full');
});

test('presets filter to my, unassigned or overdue tickets and show counts', function () {
    Ticket::factory()->assignedTo($this->agent)->create(['subject' => 'Mine']);
    Ticket::factory()->create(['subject' => 'Nobody yet']);
    Ticket::factory()->overdue()->assignedTo(User::factory()->agent()->create())->create(['subject' => 'Late one']);

    $this->actingAs($this->agent);

    $page = Livewire::test('pages::tickets.queue');
    expect($page->instance()->counts)->toBe(['mine' => 1, 'unassigned' => 1, 'overdue' => 1]);

    $page->call('preset', 'mine')->assertSee('Mine')->assertDontSee('Nobody yet')->assertDontSee('Late one')
        ->call('preset', 'unassigned')->assertSee('Nobody yet')->assertDontSee('Mine')
        ->call('preset', 'overdue')->assertSee('Late one')->assertDontSee('Nobody yet')
        ->call('resetFilters')->assertSee('Mine')->assertSee('Nobody yet');
});

test('filters are read from the URL', function () {
    Ticket::factory()->resolved()->create(['subject' => 'Solved yesterday']);

    $this->actingAs($this->agent)
        ->get(route('tickets.queue', ['status' => 'resolved']))
        ->assertOk()
        ->assertSee('Solved yesterday');
});

test('an agent takes an unassigned ticket from the queue', function () {
    $ticket = Ticket::factory()->create();

    $this->actingAs($this->agent);

    Livewire::test('pages::tickets.queue')->call('take', $ticket->id)->assertHasNoErrors();

    expect($ticket->fresh()->assignee_id)->toBe($this->agent->id)
        ->and($ticket->fresh()->status)->toBe(TicketStatus::Open);
});

test("an agent cannot take another agent's ticket from the queue", function () {
    $other = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($other)->create();

    $this->actingAs($this->agent);

    Livewire::test('pages::tickets.queue')->call('take', $ticket->id)->assertForbidden();

    expect($ticket->fresh()->assignee_id)->toBe($other->id);
});

test('overdue tickets are flagged', function () {
    Ticket::factory()->overdue()->create();

    $this->actingAs($this->agent);

    Livewire::test('pages::tickets.queue')->assertSeeHtml('data-test="sla-overdue"');
});
