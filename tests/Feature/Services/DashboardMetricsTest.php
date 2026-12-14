<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\DashboardMetrics;

function resolvedTicket(int $hoursToResolve, ?int $slaHours, int $daysAgo = 1, array $attributes = []): Ticket
{
    $created = now()->subDays($daysAgo)->subHours($hoursToResolve);

    return Ticket::factory()->resolved()->create([
        'created_at' => $created,
        'resolved_at' => $created->addHours($hoursToResolve),
        'sla_due_at' => $slaHours === null ? null : $created->addHours($slaHours),
        ...$attributes,
    ]);
}

test('open tickets are counted per active status, with overdue and unassigned', function () {
    $agent = User::factory()->agent()->create();
    Ticket::factory()->count(2)->create();
    Ticket::factory()->status(TicketStatus::InProgress)->assignedTo($agent)->create();
    Ticket::factory()->overdue()->status(TicketStatus::InProgress)->assignedTo(User::factory()->agent()->create())->create();
    Ticket::factory()->resolved()->create();
    Ticket::factory()->closed()->create();

    $metrics = app(DashboardMetrics::class)->for($agent);

    expect($metrics['open'])->toBe(4)
        ->and($metrics['by_status'])->toBe(['new' => 2, 'open' => 0, 'in_progress' => 2, 'pending_user' => 0])
        ->and($metrics['overdue'])->toBe(1)
        ->and($metrics['unassigned'])->toBe(2)
        ->and($metrics['mine'])->toBe(1);
});

test('average resolution time and SLA compliance cover the last 30 days only', function () {
    $agent = User::factory()->agent()->create();
    resolvedTicket(hoursToResolve: 2, slaHours: 4);
    resolvedTicket(hoursToResolve: 10, slaHours: 8);
    resolvedTicket(hoursToResolve: 6, slaHours: null);
    resolvedTicket(hoursToResolve: 100, slaHours: 4, daysAgo: 31);

    $metrics = app(DashboardMetrics::class)->for($agent);

    expect($metrics['resolved_count'])->toBe(3)
        ->and($metrics['average_resolution_seconds'])->toBe(6 * 3600)
        ->and($metrics['sla_met_percent'])->toBe(50);
});

test('closed tickets still count towards resolution time; reopened ones do not', function () {
    $agent = User::factory()->agent()->create();
    $closed = resolvedTicket(hoursToResolve: 4, slaHours: 8);
    $closed->forceFill(['status' => TicketStatus::Closed, 'closed_at' => now()])->save();
    Ticket::factory()->status(TicketStatus::Open)->create(['resolved_at' => null]);

    $metrics = app(DashboardMetrics::class)->for($agent);

    expect($metrics['resolved_count'])->toBe(1)
        ->and($metrics['average_resolution_seconds'])->toBe(4 * 3600);
});

test('without resolved tickets there is no average to show', function () {
    $metrics = app(DashboardMetrics::class)->for(User::factory()->agent()->create());

    expect($metrics['average_resolution_seconds'])->toBeNull()
        ->and($metrics['sla_met_percent'])->toBeNull()
        ->and($metrics['open'])->toBe(0);
});

test('a requester\'s figures only include their own tickets', function () {
    $requester = User::factory()->requester()->create();
    Ticket::factory()->for($requester, 'requester')->create();
    resolvedTicket(hoursToResolve: 3, slaHours: 8, attributes: ['requester_id' => $requester->id]);
    Ticket::factory()->count(3)->create();
    Ticket::factory()->overdue()->create();
    resolvedTicket(hoursToResolve: 50, slaHours: 8);

    $metrics = app(DashboardMetrics::class)->for($requester);

    expect($metrics['open'])->toBe(1)
        ->and($metrics['overdue'])->toBe(0)
        ->and($metrics['resolved_count'])->toBe(1)
        ->and($metrics['average_resolution_seconds'])->toBe(3 * 3600);
});
