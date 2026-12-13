<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('a deactivated user is refused even with the correct password', function () {
    $user = User::factory()->inactive()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors(['email' => trans('auth.inactive')]);
    $this->assertGuest();
});

test('a wrong password on a deactivated account gets the generic error, not the account state', function () {
    $user = User::factory()->inactive()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
    $this->assertGuest();
});

test('a deactivated user with two-factor enabled never reaches the two-factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    $user = User::factory()->inactive()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertRedirect()
        ->assertSessionHasErrors(['email' => trans('auth.inactive')])
        ->assertSessionMissing('login.id');
    $this->assertGuest();
});

test('a user deactivated during their session is signed out on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();
    $response = $this->get(route('dashboard'));

    $response
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => trans('auth.inactive')]);
    $this->assertGuest();
});
