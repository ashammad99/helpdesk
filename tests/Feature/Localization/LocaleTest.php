<?php

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Models\User;

test('guests get the arabic right-to-left interface by default', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="ar"', escape: false)
        ->assertSee('dir="rtl"', escape: false)
        ->assertSee('تسجيل الدخول');
});

test('a user who prefers english gets the left-to-right interface', function () {
    $this->actingAs(User::factory()->english()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="en"', escape: false)
        ->assertSee('dir="ltr"', escape: false)
        ->assertSee('Dashboard');
});

test('a guest can switch language for their session', function () {
    $this->from(route('login'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('login'))
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');

    $this->get(route('login'))
        ->assertSee('dir="ltr"', escape: false)
        ->assertSee('Log in to your account');
});

test('a signed-in user\'s language choice is saved to their profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->locale)->toBe(Locale::English);
});

test('the saved profile language wins over a stale session value', function () {
    $user = User::factory()->english()->create();

    $this->actingAs($user)
        ->withSession([SetLocale::SESSION_KEY => 'ar'])
        ->get(route('dashboard'))
        ->assertSee('lang="en"', escape: false);
});

test('an unsupported language is rejected and nothing changes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->put(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale')
        ->assertSessionMissing(SetLocale::SESSION_KEY);

    expect($user->refresh()->locale)->toBe(Locale::Arabic);
});

test('a tampered session locale falls back to the default language', function () {
    $this->withSession([SetLocale::SESSION_KEY => 'xx'])
        ->get(route('login'))
        ->assertSee('lang="ar"', escape: false);
});

test('the language switcher offers the other language in its own name', function () {
    $this->get(route('login'))
        ->assertSee('data-test="locale-switch-en"', escape: false)
        ->assertSee('English')
        ->assertDontSee('data-test="locale-switch-ar"', escape: false);
});
