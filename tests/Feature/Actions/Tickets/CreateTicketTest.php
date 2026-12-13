<?php

use App\Actions\Tickets\CreateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\User;

beforeEach(function () {
    $this->travelTo('2026-03-01 10:00');
    SlaPolicy::factory()->create(['priority' => TicketPriority::Medium, 'resolution_minutes' => 1440]);
    SlaPolicy::factory()->create(['priority' => TicketPriority::Critical, 'resolution_minutes' => 240]);
});

test('a new ticket is opened for the requester with a reference and SLA deadline', function () {
    $requester = User::factory()->requester()->create();

    $ticket = app(CreateTicket::class)->handle($requester, '  VPN keeps disconnecting ', ' Since this morning. ');

    expect($ticket->reference)->toBe('HD-2026-00001')
        ->and($ticket->status)->toBe(TicketStatus::New)
        ->and($ticket->priority)->toBe(TicketPriority::Medium)
        ->and($ticket->source)->toBe(TicketSource::Web)
        ->and($ticket->requester->is($requester))->toBeTrue()
        ->and($ticket->assignee_id)->toBeNull()
        ->and($ticket->sla_due_at?->toDateTimeString())->toBe('2026-03-02 10:00:00');
    $this->assertDatabaseHas('tickets', [
        'id' => $ticket->id,
        'subject' => 'VPN keeps disconnecting',
        'description' => 'Since this morning.',
    ]);
});

test('the priority comes from the category default', function () {
    $category = Category::factory()->create(['default_priority' => TicketPriority::Critical]);

    $ticket = app(CreateTicket::class)->handle(User::factory()->requester()->create(), 'Ransomware warning', 'Pop-up on my PC', $category);

    expect($ticket->priority)->toBe(TicketPriority::Critical)
        ->and($ticket->category_id)->toBe($category->id)
        ->and($ticket->sla_due_at?->toDateTimeString())->toBe('2026-03-01 14:00:00');
});

test('consecutive tickets get consecutive references', function () {
    $requester = User::factory()->requester()->create();
    $create = app(CreateTicket::class);

    $first = $create->handle($requester, 'First', 'One');
    $second = $create->handle($requester, 'Second', 'Two', source: TicketSource::Agent);

    expect([$first->reference, $second->reference])->toBe(['HD-2026-00001', 'HD-2026-00002'])
        ->and($second->source)->toBe(TicketSource::Agent);
});
