<?php

use App\Enums\Contracts\HasBadge;
use App\Enums\Role;
use App\Enums\TicketEvent;
use App\Enums\TicketPriority;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use Illuminate\Support\Facades\App;

dataset('badge enums', [
    'TicketStatus' => TicketStatus::class,
    'TicketPriority' => TicketPriority::class,
    'TicketSource' => TicketSource::class,
    'Role' => Role::class,
]);

test('every case has its own label in arabic and english', function (string $enum, string $locale) {
    App::setLocale($locale);

    $labels = array_map(fn (HasBadge $case) => $case->label(), $enum::cases());

    expect($labels)->each->not->toStartWith('enums.')
        ->and(array_unique($labels))->toHaveCount(count($labels));
})->with('badge enums')->with(['ar', 'en']);

test('every ticket timeline event has its own label in arabic and english', function (string $locale) {
    App::setLocale($locale);

    $labels = array_map(fn (TicketEvent $case) => $case->label(), TicketEvent::cases());

    expect($labels)->each->not->toStartWith('enums.')
        ->and(array_unique($labels))->toHaveCount(count($labels));
})->with(['ar', 'en']);

test('every case uses a badge colour flux can render', function (string $enum) {
    $fluxColors = [
        'zinc', 'red', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal',
        'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink', 'rose',
    ];

    foreach ($enum::cases() as $case) {
        expect($case->color())->toBeIn($fluxColors);
    }
})->with('badge enums');

test('options list every case with its translated label', function () {
    App::setLocale('ar');

    expect(TicketPriority::options())->toBe([
        'low' => 'منخفضة',
        'medium' => 'متوسطة',
        'high' => 'عالية',
        'critical' => 'حرجة',
    ]);
});
