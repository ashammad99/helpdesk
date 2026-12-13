<?php

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\CreateTicket;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->requester = User::factory()->requester()->create();
    $this->ticket = app(CreateTicket::class)->handle($this->requester, 'VPN', 'Report attached', attachments: [pdfUpload('VPN report.pdf')]);
    $this->attachment = $this->ticket->attachments()->sole();
});

test('the requester downloads an attachment of their own ticket', function () {
    $response = $this->actingAs($this->requester)->get(route('attachments.show', $this->attachment));

    $response->assertOk()
        ->assertDownload('VPN report.pdf')
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Security-Policy'))->toContain('sandbox');
});

test("another requester gets 403 for someone else's attachment", function () {
    $this->actingAs(User::factory()->requester()->create())
        ->get(route('attachments.show', $this->attachment))
        ->assertForbidden();
});

test('guests are sent to the login page', function () {
    $this->get(route('attachments.show', $this->attachment))->assertRedirect(route('login'));
});

test('staff can download any ticket attachment', function () {
    $this->actingAs(User::factory()->agent()->create())
        ->get(route('attachments.show', $this->attachment))
        ->assertOk();
});

test('images are displayed inline, not downloaded', function () {
    $ticket = app(CreateTicket::class)->handle($this->requester, 'Screen', 'Photo', attachments: [pngUpload()]);

    $response = $this->actingAs($this->requester)->get(route('attachments.show', $ticket->attachments()->sole()));

    $response->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

test('an attachment on an internal note is hidden from the requester', function () {
    $agent = User::factory()->agent()->create();
    $note = app(AddTicketComment::class)->handle($agent, $this->ticket, 'Staff log', internal: true, attachments: [
        uploadWithContent('server.log', "ERROR\n"),
    ]);
    $attachment = $note->attachments()->sole();

    $this->actingAs($this->requester)->get(route('attachments.show', $attachment))->assertForbidden();
    $this->actingAs($agent)->get(route('attachments.show', $attachment))->assertOk();
});

test('an attachment on a public comment is visible to the requester', function () {
    $agent = User::factory()->agent()->create();
    $comment = app(AddTicketComment::class)->handle($agent, $this->ticket, 'Try this guide', attachments: [pdfUpload('guide.pdf')]);

    $this->actingAs($this->requester)
        ->get(route('attachments.show', $comment->attachments()->sole()))
        ->assertOk();
});

test('attachments of a deleted ticket are not served', function () {
    $this->ticket->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('attachments.show', $this->attachment))
        ->assertForbidden();
});

test('a missing file returns 404', function () {
    Storage::disk('local')->delete($this->attachment->path);

    $this->actingAs($this->requester)->get(route('attachments.show', $this->attachment))->assertNotFound();
});

test('private files are not reachable through a public storage URL', function () {
    $this->get('/storage/'.$this->attachment->path)->assertNotFound();
});

test('an unknown attachment id returns 404', function () {
    $this->actingAs($this->requester)->get(route('attachments.show', Attachment::max('id') + 1))->assertNotFound();
});

test('ticket factory attachments use the morph map name', function () {
    expect(Attachment::factory()->create()->attachable)->toBeInstanceOf(Ticket::class);
});
