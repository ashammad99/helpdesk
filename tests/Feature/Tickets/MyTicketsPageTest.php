<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->requester = User::factory()->requester()->create();
    $this->actingAs($this->requester);
});

test('only the requester\'s own active tickets are listed by default', function () {
    Ticket::factory()->for($this->requester, 'requester')->create(['subject' => 'My VPN issue']);
    Ticket::factory()->for($this->requester, 'requester')->resolved()->create(['subject' => 'My solved printer']);
    Ticket::factory()->create(['subject' => 'Someone else laptop']);

    Livewire::test('pages::tickets.index')
        ->assertSee('My VPN issue')
        ->assertDontSee('My solved printer')
        ->assertDontSee('Someone else laptop');
});

test('the filter shows resolved, closed or all tickets', function () {
    Ticket::factory()->for($this->requester, 'requester')->create(['subject' => 'Open one']);
    Ticket::factory()->for($this->requester, 'requester')->resolved()->create(['subject' => 'Resolved one']);
    Ticket::factory()->for($this->requester, 'requester')->closed()->create(['subject' => 'Closed one']);

    Livewire::test('pages::tickets.index')
        ->call('setFilter', 'resolved')
        ->assertSee('Resolved one')->assertDontSee('Open one')->assertDontSee('Closed one')
        ->call('setFilter', 'all')
        ->assertSee('Resolved one')->assertSee('Open one')->assertSee('Closed one')
        ->call('setFilter', 'bogus')
        ->assertSet('filter', 'active');
});

test('search matches reference or subject within the requester\'s tickets', function () {
    Ticket::factory()->for($this->requester, 'requester')->create(['reference' => 'HD-2026-00007', 'subject' => 'Email bounce']);
    Ticket::factory()->for($this->requester, 'requester')->create(['subject' => 'الطابعة لا تعمل']);
    Ticket::factory()->create(['subject' => 'الطابعة في الطابق الثاني']);

    Livewire::test('pages::tickets.index')
        ->set('search', '00007')
        ->assertSee('Email bounce')->assertDontSee('الطابعة')
        ->set('search', 'الطابعة')
        ->assertSee('الطابعة لا تعمل')->assertDontSee('الطابق الثاني');
});

test('an empty list explains there are no tickets yet', function () {
    Livewire::test('pages::tickets.index')->assertSee(__('tickets.index.empty'));
});

test('the list is paginated', function () {
    Ticket::factory()->count(16)->for($this->requester, 'requester')->status(TicketStatus::Open)->create();

    expect(Livewire::test('pages::tickets.index')->instance()->tickets->total())->toBe(16)
        ->and(Livewire::test('pages::tickets.index')->instance()->tickets->count())->toBe(15);
});
