<?php

test('the home page sends visitors to the dashboard', function () {
    $this->get(route('home'))->assertRedirect(route('dashboard'));
});

test('guests are asked to log in', function () {
    $this->followingRedirects()
        ->get(route('home'))
        ->assertOk()
        ->assertSee('data-test="login-button"', escape: false);
});
