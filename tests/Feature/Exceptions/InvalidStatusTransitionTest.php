<?php

use App\Enums\TicketStatus;
use App\Exceptions\InvalidStatusTransition;
use Illuminate\Support\Facades\App;

test('a disallowed transition is rejected with a translated message', function () {
    App::setLocale('en');

    expect(fn () => TicketStatus::Closed->ensureCanTransitionTo(TicketStatus::Open))
        ->toThrow(InvalidStatusTransition::class, 'A ticket cannot move from "Closed" to "Open".');
});

test('the rejection message is shown in arabic for arabic users', function () {
    App::setLocale('ar');

    expect(fn () => TicketStatus::New->ensureCanTransitionTo(TicketStatus::Closed))
        ->toThrow(InvalidStatusTransition::class, 'لا يمكن نقل التذكرة من حالة «جديدة» إلى «مغلقة».');
});

test('the exception records both statuses', function () {
    $exception = InvalidStatusTransition::between(TicketStatus::PendingUser, TicketStatus::Open);

    expect($exception->from)->toBe(TicketStatus::PendingUser)
        ->and($exception->to)->toBe(TicketStatus::Open);
});

test('reopening a resolved ticket passes the check', function () {
    expect(fn () => TicketStatus::Resolved->ensureCanTransitionTo(TicketStatus::Open))
        ->not->toThrow(InvalidStatusTransition::class);
});
