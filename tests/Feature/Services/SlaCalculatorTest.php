<?php

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Services\SlaCalculator;
use Carbon\CarbonImmutable;

beforeEach(function () {
    SlaPolicy::factory()->create(['priority' => TicketPriority::Critical, 'response_minutes' => 15, 'resolution_minutes' => 240]);
    SlaPolicy::factory()->create(['priority' => TicketPriority::Low, 'response_minutes' => 480, 'resolution_minutes' => 4320]);
});

test('the resolution deadline is the creation time plus the policy minutes', function () {
    $due = app(SlaCalculator::class)->resolutionDueAt(TicketPriority::Critical, CarbonImmutable::parse('2026-03-01 10:00'));

    expect($due?->toDateTimeString())->toBe('2026-03-01 14:00:00');
});

test('the response deadline uses the response minutes', function () {
    $due = app(SlaCalculator::class)->responseDueAt(TicketPriority::Critical, CarbonImmutable::parse('2026-03-01 10:00'));

    expect($due?->toDateTimeString())->toBe('2026-03-01 10:15:00');
});

test('the 24/7 clock runs through nights and weekends', function () {
    // Thursday evening + 3 days lands on Sunday evening, weekend included.
    $due = app(SlaCalculator::class)->resolutionDueAt(TicketPriority::Low, CarbonImmutable::parse('2026-03-05 18:30'));

    expect($due?->toDateTimeString())->toBe('2026-03-08 18:30:00');
});

test('a priority without a policy has no deadline', function () {
    $calculator = app(SlaCalculator::class);

    expect($calculator->resolutionDueAt(TicketPriority::High, CarbonImmutable::now()))->toBeNull()
        ->and($calculator->responseDueAt(TicketPriority::High, CarbonImmutable::now()))->toBeNull();
});

test('changing priority moves the deadline from the original creation time', function () {
    $ticket = Ticket::factory()->priority(TicketPriority::Low)->create(['created_at' => '2026-03-01 10:00']);
    $this->travelTo('2026-03-02 09:00');

    $ticket->priority = TicketPriority::Critical;
    app(SlaCalculator::class)->apply($ticket);

    expect($ticket->sla_due_at?->toDateTimeString())->toBe('2026-03-01 14:00:00');
});
