<?php

use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs(User::factory()->requester()->create())->get(route('dashboard'))->assertOk();
});

test('staff see helpdesk-wide figures with links into the queue', function () {
    Ticket::factory()->count(2)->create();
    Ticket::factory()->overdue()->create();

    $this->actingAs(User::factory()->agent()->create());

    Livewire::test('pages::dashboard')
        ->assertSeeHtml('data-test="stat-unassigned"')
        ->assertSeeHtml('data-test="status-count-new">3<')
        ->assertSee(route('tickets.queue', ['overdue' => 1]), escape: false)
        ->assertSee(route('tickets.queue', ['status' => 'new']), escape: false);
});

test('requesters see only their own figures and no queue links', function () {
    $requester = User::factory()->requester()->create();
    Ticket::factory()->for($requester, 'requester')->create();
    Ticket::factory()->count(4)->create();

    $this->actingAs($requester);

    Livewire::test('pages::dashboard')
        ->assertDontSeeHtml('data-test="stat-unassigned"')
        ->assertSeeHtml('data-test="status-count-new">1<')
        ->assertDontSee(route('tickets.queue'), escape: false);
});

test('an empty helpdesk shows a friendly message instead of empty bars', function () {
    $this->actingAs(User::factory()->agent()->create());

    Livewire::test('pages::dashboard')
        ->assertSee(__('overview.nothing_open'))
        ->assertSee(__('overview.no_data'));
});
