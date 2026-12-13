<?php

use App\Services\TicketReferenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

test('references are sequential within a year', function () {
    $generator = app(TicketReferenceGenerator::class);
    $at = CarbonImmutable::parse('2026-03-01 10:00');

    $references = [$generator->next($at), $generator->next($at), $generator->next($at)];

    expect($references)->toBe(['HD-2026-00001', 'HD-2026-00002', 'HD-2026-00003']);
});

test('numbering restarts at 1 in a new year', function () {
    $generator = app(TicketReferenceGenerator::class);
    $generator->next(CarbonImmutable::parse('2026-12-31 23:59'));
    $generator->next(CarbonImmutable::parse('2026-12-31 23:59'));

    $reference = $generator->next(CarbonImmutable::parse('2027-01-01 00:00'));

    expect($reference)->toBe('HD-2027-00001');
});

test('each year keeps its own counter', function () {
    $generator = app(TicketReferenceGenerator::class);
    $generator->next(CarbonImmutable::parse('2026-06-01'));
    $generator->next(CarbonImmutable::parse('2027-01-05'));

    $reference = $generator->next(CarbonImmutable::parse('2026-06-02'));

    expect($reference)->toBe('HD-2026-00002');
});

test('a number issued in a rolled-back transaction is reused, leaving no gap', function () {
    $generator = app(TicketReferenceGenerator::class);
    $at = CarbonImmutable::parse('2026-03-01');
    $generator->next($at);

    try {
        DB::transaction(function () use ($generator, $at) {
            $generator->next($at);

            throw new RuntimeException('ticket insert failed');
        });
    } catch (RuntimeException) {
    }

    expect($generator->next($at))->toBe('HD-2026-00002');
});

test('numbers beyond five digits keep counting', function () {
    DB::table('ticket_sequences')->insert(['year' => 2026, 'last_number' => 99_999]);

    $reference = app(TicketReferenceGenerator::class)->next(CarbonImmutable::parse('2026-05-01'));

    expect($reference)->toBe('HD-2026-100000');
});
