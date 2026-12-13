<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->requester = User::factory()->requester()->create();
    $this->agent = User::factory()->agent()->create(['name' => 'Agent Sara']);
    $this->ticket = Ticket::factory()->for($this->requester, 'requester')->status(TicketStatus::InProgress)->assignedTo($this->agent)->create();
});

test('the requester sees public replies but never internal notes', function () {
    TicketComment::factory()->for($this->ticket)->for($this->agent, 'author')->create(['body' => 'Please restart your laptop']);
    TicketComment::factory()->for($this->ticket)->for($this->agent, 'author')->internal()->create(['body' => 'User is on the old VPN client']);

    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSee('Please restart your laptop')
        ->assertDontSee('User is on the old VPN client')
        ->assertDontSee(__('tickets.show.internal_note'));
});

test('staff see internal notes, marked as such', function () {
    TicketComment::factory()->for($this->ticket)->for($this->agent, 'author')->internal()->create(['body' => 'User is on the old VPN client']);

    $this->actingAs($this->agent);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSee('User is on the old VPN client')
        ->assertSee(__('tickets.show.internal_note'));
});

test('the requester replies with an attachment', function () {
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->set('body', 'Here is the screenshot')
        ->set('attachments', [pngUpload('screen.png')])
        ->call('reply')
        ->assertHasNoErrors()
        ->assertSet('body', '')
        ->assertSet('attachments', [])
        ->assertSee('Here is the screenshot');

    $comment = $this->ticket->comments()->sole();
    expect($comment->is_internal)->toBeFalse()
        ->and($comment->attachments()->sole()->original_name)->toBe('screen.png');
});

test('a reply on a ticket waiting for the user moves it back to in progress', function () {
    $this->ticket->forceFill(['status' => TicketStatus::PendingUser])->save();
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSee(__('tickets.show.notice.pending_user'))
        ->set('body', 'Done, still broken')
        ->call('reply');

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::InProgress);
});

test('a reply needs a body', function () {
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->call('reply')
        ->assertHasErrors(['body' => 'required']);
});

test('a closed ticket shows no reply form and rejects a forced reply', function () {
    $this->ticket->forceFill(['status' => TicketStatus::Closed, 'closed_at' => now()])->save();
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSee(__('tickets.show.notice.closed'))
        ->assertDontSee(__('tickets.show.send'))
        ->set('body', 'Hello?')
        ->call('reply')
        ->assertForbidden();

    expect($this->ticket->comments()->count())->toBe(0);
});

test('the requester reopens a resolved ticket from its page', function () {
    $this->ticket->forceFill(['status' => TicketStatus::Resolved, 'resolved_at' => now()])->save();
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSee(__('tickets.show.reopen'))
        ->call('reopen')
        ->assertSee(TicketStatus::Open->label());

    expect($this->ticket->fresh()->status)->toBe(TicketStatus::Open);
});

test('the reopen button only appears on resolved tickets', function () {
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertDontSee(__('tickets.show.reopen'))
        ->call('reopen')
        ->assertForbidden();
});

test('another requester cannot act on the ticket through the component', function () {
    $this->actingAs(User::factory()->requester()->create());

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])->assertForbidden();
});

test('the tracker marks the current stage', function () {
    $this->actingAs($this->requester);

    Livewire::test('pages::tickets.show', ['ticket' => $this->ticket])
        ->assertSeeHtml('aria-current="step"')
        ->assertSee(TicketStatus::InProgress->label());
});
