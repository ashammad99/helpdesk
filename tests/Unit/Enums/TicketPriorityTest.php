<?php

use App\Enums\TicketPriority;

test('priorities rank from least to most urgent', function () {
    $priorities = TicketPriority::cases();

    usort($priorities, fn (TicketPriority $a, TicketPriority $b) => $a->rank() <=> $b->rank());

    expect($priorities)->toBe([
        TicketPriority::Low,
        TicketPriority::Medium,
        TicketPriority::High,
        TicketPriority::Critical,
    ]);
});
