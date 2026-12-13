<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->requester = User::factory()->requester()->create();
    $this->actingAs($this->requester);
});

test('a requester raises a ticket with a category and attachments', function () {
    $category = Category::factory()->create(['default_priority' => TicketPriority::High]);

    Livewire::test('pages::tickets.create')
        ->set('subject', 'VPN drops every hour')
        ->set('description', 'Since the update yesterday.')
        ->set('categoryId', (string) $category->id)
        ->set('attachments', [pngUpload('error.png'), pdfUpload('log.pdf')])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('tickets.show', Ticket::sole()));

    $ticket = Ticket::sole();
    expect($ticket->requester->is($this->requester))->toBeTrue()
        ->and($ticket->status)->toBe(TicketStatus::New)
        ->and($ticket->priority)->toBe(TicketPriority::High)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->attachments()->pluck('original_name')->sort()->values()->all())->toBe(['error.png', 'log.pdf'])
        ->and(session('status'))->toBe(__('tickets.create.created', ['reference' => $ticket->reference]));
});

test('subject and description are required', function () {
    Livewire::test('pages::tickets.create')
        ->call('save')
        ->assertHasErrors(['subject' => 'required', 'description' => 'required']);

    expect(Ticket::count())->toBe(0);
});

test('an inactive or unknown category is rejected', function (int $categoryId) {
    Livewire::test('pages::tickets.create')
        ->set('subject', 'Subject')
        ->set('description', 'Description')
        ->set('categoryId', (string) $categoryId)
        ->call('save')
        ->assertHasErrors('categoryId');
})->with([
    'inactive' => fn () => Category::factory()->inactive()->create()->id,
    'unknown' => 999,
]);

test('only active categories are offered', function () {
    Category::factory()->create(['name_en' => 'Active Cat', 'name_ar' => 'فئة نشطة']);
    Category::factory()->inactive()->create(['name_en' => 'Old Cat', 'name_ar' => 'فئة قديمة']);

    Livewire::test('pages::tickets.create')->assertSee('فئة نشطة')->assertDontSee('فئة قديمة');
});

test('a disguised upload is rejected by its real content, not the name or browser type', function () {
    $textAsImage = UploadedFile::fake()->createWithContent('screenshot.png', "just some text\n")->mimeType('image/png');

    Livewire::test('pages::tickets.create')
        ->set('subject', 'Subject')
        ->set('description', 'Description')
        ->set('attachments', [$textAsImage])
        ->call('save')
        ->assertHasErrors('attachments.0');

    expect(Ticket::count())->toBe(0);
});

test('a selected file can be removed before submitting', function () {
    Livewire::test('pages::tickets.create')
        ->set('attachments', [pngUpload('a.png'), pdfUpload('b.pdf')])
        ->call('removeAttachment', 0)
        ->assertCount('attachments', 1);
});

test('ticket creation is rate limited per user', function () {
    $page = Livewire::test('pages::tickets.create');

    foreach (range(1, 5) as $attempt) {
        $page->set('subject', "Ticket {$attempt}")->set('description', 'x')->call('save')->assertHasNoErrors();
        $page = Livewire::test('pages::tickets.create');
    }

    $page->set('subject', 'One too many')->set('description', 'x')->call('save')->assertHasErrors('subject');
    expect(Ticket::count())->toBe(5);
});

test('form input cannot set fields outside the form', function () {
    Livewire::test('pages::tickets.create')
        ->set('subject', 'Subject')
        ->set('description', 'Description')
        ->call('save');

    $ticket = Ticket::sole();
    expect($ticket->status)->toBe(TicketStatus::New)
        ->and($ticket->assignee_id)->toBeNull();
});
