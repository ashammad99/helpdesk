<?php

use App\Enums\Locale;

test('arabic is written right-to-left', function () {
    expect(Locale::Arabic->direction())->toBe('rtl')
        ->and(Locale::Arabic->isRtl())->toBeTrue();
});

test('english is written left-to-right', function () {
    expect(Locale::English->direction())->toBe('ltr')
        ->and(Locale::English->isRtl())->toBeFalse();
});

test('each language is named in its own script', function () {
    expect(Locale::Arabic->nativeName())->toBe('العربية')
        ->and(Locale::English->nativeName())->toBe('English');
});

test('supported locale codes are listed', function () {
    expect(Locale::values())->toBe(['ar', 'en']);
});
