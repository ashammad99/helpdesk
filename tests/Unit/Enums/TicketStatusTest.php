<?php

use App\Enums\TicketStatus;

/*
 * The approved workflow, written out independently of the enum so that a change to
 * TicketStatus::allowedTransitions() that breaks the agreed rules fails here.
 */
dataset('workflow', function () {
    $allowed = [
        'new' => ['open', 'in_progress', 'pending_user', 'resolved'],
        'open' => ['in_progress', 'pending_user', 'resolved'],
        'in_progress' => ['open', 'pending_user', 'resolved'],
        'pending_user' => ['in_progress', 'resolved'],
        'resolved' => ['closed', 'open'],
        'closed' => [],
    ];

    foreach ($allowed as $from => $targets) {
        foreach (array_keys($allowed) as $to) {
            $verdict = in_array($to, $targets, true) ? 'allowed' : 'rejected';

            yield "{$from} → {$to} is {$verdict}" => [$from, $to, $verdict === 'allowed'];
        }
    }
});

test('transitions follow the approved workflow', function (string $from, string $to, bool $expected) {
    expect(TicketStatus::from($from)->canTransitionTo(TicketStatus::from($to)))->toBe($expected);
})->with('workflow');

test('closed is the only final status', function () {
    $final = array_filter(TicketStatus::cases(), fn (TicketStatus $status) => $status->isFinal());

    expect(array_values($final))->toBe([TicketStatus::Closed]);
});

test('resolved and closed tickets are no longer active', function () {
    expect(TicketStatus::activeCases())->toBe([
        TicketStatus::New,
        TicketStatus::Open,
        TicketStatus::InProgress,
        TicketStatus::PendingUser,
    ]);
});
