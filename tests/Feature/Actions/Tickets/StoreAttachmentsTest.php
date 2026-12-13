<?php

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\CreateTicket;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Storage::fake('local');
    $this->requester = User::factory()->requester()->create();
});

test('ticket attachments are stored privately under random names', function () {
    $ticket = app(CreateTicket::class)->handle($this->requester, 'Printer', 'See photo', attachments: [
        pngUpload('../../etc/My Printer.png'),
        pdfUpload('Invoice.PDF'),
    ]);

    $attachments = $ticket->attachments()->orderBy('id')->get();

    expect($attachments)->toHaveCount(2)
        ->and($attachments->pluck('original_name')->all())->toBe(['My Printer.png', 'Invoice.PDF'])
        ->and($attachments->pluck('mime_type')->all())->toBe(['image/png', 'application/pdf'])
        ->and($attachments[0]->uploader->is($this->requester))->toBeTrue()
        ->and($attachments[0]->attachable_type)->toBe('ticket');

    foreach ($attachments as $attachment) {
        expect($attachment->disk)->toBe('local')
            ->and($attachment->path)->toMatch('#^attachments/\d{4}/\d{2}/[0-9a-f-]{36}\.(png|pdf)$#')
            ->and($attachment->size)->toBeGreaterThan(0);
        Storage::disk('local')->assertExists($attachment->path);
    }
});

test('a rejected file stores nothing and creates no ticket', function () {
    expect(fn () => app(CreateTicket::class)->handle($this->requester, 'Logs', 'Attached', attachments: [
        pngUpload(),
        zipUpload('logs.zip'),
    ]))->toThrow(ValidationException::class);

    expect(Ticket::count())->toBe(0)
        ->and(Attachment::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

test('comment attachments belong to the comment', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->assignedTo($agent)->create();

    $note = app(AddTicketComment::class)->handle($agent, $ticket, 'Error log', internal: true, attachments: [
        uploadWithContent('error.log', "ERROR disk full\n"),
    ]);

    expect($note->attachments()->sole()->original_name)->toBe('error.log')
        ->and($ticket->attachments()->count())->toBe(0);
});
