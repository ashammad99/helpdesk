<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketQueue;

beforeEach(function () {
    $this->agent = User::factory()->agent()->create();
});

function queueIds(User $viewer, mixed ...$filters): array
{
    return app(TicketQueue::class)->query($viewer, ...$filters)->pluck('id')->all();
}

test('by default only active tickets are listed', function () {
    $open = Ticket::factory()->status(TicketStatus::Open)->create();
    Ticket::factory()->resolved()->create();
    Ticket::factory()->closed()->create();

    expect(queueIds($this->agent))->toBe([$open->id]);
});

test('status "all" and a specific status', function () {
    $open = Ticket::factory()->status(TicketStatus::Open)->create();
    $resolved = Ticket::factory()->resolved()->create();

    expect(queueIds($this->agent, status: 'all'))->toEqualCanonicalizing([$open->id, $resolved->id])
        ->and(queueIds($this->agent, status: 'resolved'))->toBe([$resolved->id]);
});

test('priority, category and overdue filters', function () {
    $category = Category::factory()->create();
    $critical = Ticket::factory()->priority(TicketPriority::Critical)->create(['category_id' => $category->id]);
    $overdue = Ticket::factory()->overdue()->create();

    expect(queueIds($this->agent, priority: 'critical'))->toBe([$critical->id])
        ->and(queueIds($this->agent, category: (string) $category->id))->toBe([$critical->id])
        ->and(queueIds($this->agent, overdueOnly: true))->toBe([$overdue->id]);
});

test('assignee filter: me, unassigned or a specific agent', function () {
    $other = User::factory()->agent()->create();
    $mine = Ticket::factory()->assignedTo($this->agent)->create();
    $theirs = Ticket::factory()->assignedTo($other)->create();
    $unassigned = Ticket::factory()->create();

    expect(queueIds($this->agent, assignee: 'me'))->toBe([$mine->id])
        ->and(queueIds($this->agent, assignee: 'unassigned'))->toBe([$unassigned->id])
        ->and(queueIds($this->agent, assignee: (string) $other->id))->toBe([$theirs->id]);
});

test('search matches reference, subject or requester name', function () {
    $byReference = Ticket::factory()->create(['reference' => 'HD-2026-00777']);
    $bySubject = Ticket::factory()->create(['subject' => 'Outlook keeps crashing']);
    $byRequester = Ticket::factory()->for(User::factory()->requester()->create(['name' => 'Huda Alharbi']), 'requester')->create();

    expect(queueIds($this->agent, search: '00777'))->toBe([$byReference->id])
        ->and(queueIds($this->agent, search: 'outlook'))->toBe([$bySubject->id])
        ->and(queueIds($this->agent, search: 'Huda'))->toBe([$byRequester->id]);
});

test('the default sort puts the nearest deadline first and tickets without one last', function () {
    $later = Ticket::factory()->create(['sla_due_at' => now()->addDays(2)]);
    $none = Ticket::factory()->create(['sla_due_at' => null]);
    $sooner = Ticket::factory()->create(['sla_due_at' => now()->addHour()]);

    expect(queueIds($this->agent))->toBe([$sooner->id, $later->id, $none->id])
        ->and(queueIds($this->agent, sort: 'newest'))->toBe([$sooner->id, $none->id, $later->id]);
});

test('unknown filter values are ignored, not trusted', function () {
    $ticket = Ticket::factory()->create();

    expect(queueIds($this->agent, status: "open' OR 1=1", priority: 'urgent', assignee: 'everyone', category: 'x', sort: 'id desc; drop'))
        ->toBe([$ticket->id]);
});

test('the queue never shows a requester more than their own tickets', function () {
    $requester = User::factory()->requester()->create();
    $own = Ticket::factory()->for($requester, 'requester')->create();
    Ticket::factory()->create();

    expect(queueIds($requester, status: 'all'))->toBe([$own->id]);
});
