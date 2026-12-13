<?php

use App\Enums\TicketPriority;
use App\Models\SlaPolicy;
use Illuminate\Database\UniqueConstraintViolationException;

test('the policy for a priority can be looked up', function () {
    $high = SlaPolicy::factory()->create(['priority' => TicketPriority::High]);
    SlaPolicy::factory()->create(['priority' => TicketPriority::Low]);

    expect(SlaPolicy::forPriority(TicketPriority::High)?->is($high))->toBeTrue();
});

test('a priority without a policy has none', function () {
    expect(SlaPolicy::forPriority(TicketPriority::Critical))->toBeNull();
});

test('a priority cannot have two policies', function () {
    SlaPolicy::factory()->create(['priority' => TicketPriority::Medium]);

    expect(fn () => SlaPolicy::factory()->create(['priority' => TicketPriority::Medium]))
        ->toThrow(UniqueConstraintViolationException::class);
});
