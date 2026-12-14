<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketCommented;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->agent = User::factory()->agent()->create(['name' => 'Agent Sara']);
    $this->ticket = Ticket::factory()->status(TicketStatus::Open)->assignedTo($this->agent)->create();
    $this->actingAs($this->agent);
});

test('the agent moves their ticket to an allowed status', function () {
    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSeeHtml('data-test="staff-panel"')
        ->set('status', 'resolved')
        ->call('updateStatus')
        ->assertHasNoErrors()
        ->assertSet('status', '');

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::Resolved);
});

test('a status outside the allowed transitions is rejected', function () {
    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('status', 'closed')
        ->call('updateStatus')
        ->assertHasErrors('status');

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::Open);
});

test('changing the priority moves the SLA deadline', function () {
    SlaPolicy::factory()->create(['priority' => TicketPriority::Critical, 'resolution_minutes' => 240]);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('priority', 'critical')
        ->call('updatePriority')
        ->assertHasNoErrors();

    $ticket = $this->ticket->fresh();
    expect($ticket->priority)->toBe(TicketPriority::Critical)
        ->and($ticket->sla_due_at?->toDateTimeString())->toBe($ticket->created_at->addMinutes(240)->toDateTimeString());
});

test('the agent hands the ticket to a colleague but not to a requester', function () {
    $colleague = User::factory()->agent()->create();

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('assignee', (string) $this->ticket->requester_id)
        ->call('updateAssignee')
        ->assertHasErrors('assignee')
        ->set('assignee', (string) $colleague->id)
        ->call('updateAssignee')
        ->assertHasNoErrors();

    expect($this->ticket->fresh()->assignee_id)->toBe($colleague->id);
});

test('an agent picks up an unassigned ticket from its page', function () {
    $ticket = Ticket::factory()->create();

    Livewire::test('pages::tickets.show', ['ticket' => $ticket])->call('assignToMe')->assertHasNoErrors();

    expect($ticket->fresh()->assignee_id)->toBe($this->agent->id);
});

test("another agent's ticket is read-only for an agent, even if they call the actions", function () {
    $this->actingAs(User::factory()->agent()->create());

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSeeHtml('data-test="read-only-notice"')
        ->assertDontSeeHtml('data-test="staff-panel"')
        ->assertDontSeeHtml('data-test="reply-form"')
        ->set('status', 'resolved')->call('updateStatus')->assertForbidden();

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])->call('assignToMe')->assertForbidden();

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::Open)
        ->and($this->ticket->fresh()->assignee_id)->toBe($this->agent->id);
});

test("an admin takes over another agent's ticket", function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])->call('assignToMe')->assertHasNoErrors();

    expect($this->ticket->fresh()->assignee_id)->toBe($admin->id);
});

test('an internal note is saved as internal and does not email the requester', function () {
    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('body', 'Escalating to the network team')
        ->set('internal', true)
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSet('internal', false);

    expect($this->ticket->comments()->sole()->is_internal)->toBeTrue();
    Notification::assertNothingSent();
});

test('a public staff reply emails the requester and records the first response', function () {
    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('body', 'Please restart the router')
        ->call('reply');

    expect($this->ticket->fresh()->first_response_at)->not->toBeNull();
    Notification::assertSentTo($this->ticket->requester, TicketCommented::class);
});

test('a requester cannot post an internal note by setting the flag', function () {
    $this->actingAs($this->ticket->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('body', 'Sneaky')
        ->set('internal', true)
        ->call('reply')
        ->assertForbidden();

    expect($this->ticket->comments()->count())->toBe(0);
});

test('requesters cannot use the staff actions', function (string $method, string $property, string $value) {
    $this->actingAs($this->ticket->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertDontSeeHtml('data-test="staff-panel"')
        ->set($property, $value)
        ->call($method)
        ->assertForbidden();
})->with([
    'status' => ['updateStatus', 'status', 'resolved'],
    'priority' => ['updatePriority', 'priority', 'critical'],
    'assignee' => ['updateAssignee', 'assignee', ''],
]);

test('staff see the timeline and SLA details; requesters do not', function () {
    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])->set('priority', 'high')->call('updatePriority');

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSeeHtml('data-test="timeline"')
        ->assertSee(__('tickets.timeline.priority_changed', ['from' => TicketPriority::Medium->label(), 'to' => TicketPriority::High->label()]))
        ->assertSee(__('tickets.staff.sla_due'));

    $this->actingAs($this->ticket->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertDontSeeHtml('data-test="timeline"')
        ->assertDontSee(__('tickets.staff.sla_due'));
});
