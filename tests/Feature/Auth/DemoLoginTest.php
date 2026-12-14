<?php

use App\Models\User;

function demoUser(string $role): User
{
    return User::factory()->{$role}()->create(['email' => config("app.demo_accounts.{$role}")]);
}

test('the quick sign-in buttons only appear in demo mode', function () {
    config(['app.demo_mode' => false]);
    $this->get(route('login'))->assertDontSeeHtml('data-test="demo-login"');

    config(['app.demo_mode' => true]);
    $this->get(route('login'))
        ->assertSeeHtml('data-test="demo-login-requester"')
        ->assertSeeHtml('data-test="demo-login-agent"')
        ->assertSeeHtml('data-test="demo-login-admin"');
});

test('quick sign-in does not exist outside demo mode', function () {
    config(['app.demo_mode' => false]);
    demoUser('admin');

    $this->post(route('demo.login', 'admin'))->assertNotFound();
    $this->assertGuest();
});

test('quick sign-in opens the configured demo account', function (string $role) {
    config(['app.demo_mode' => true]);
    $user = demoUser($role);

    $this->post(route('demo.login', $role))->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
})->with(['requester', 'agent', 'admin']);

test('quick sign-in refuses anything but an active demo account with the matching role', function () {
    config(['app.demo_mode' => true]);
    User::factory()->requester()->create(['email' => config('app.demo_accounts.admin')]);
    User::factory()->agent()->inactive()->create(['email' => config('app.demo_accounts.agent')]);

    $this->post(route('demo.login', 'admin'))->assertNotFound();
    $this->post(route('demo.login', 'agent'))->assertNotFound();
    $this->post(route('demo.login', 'requester'))->assertNotFound();
    $this->post(route('demo.login', 'root'))->assertNotFound();
    $this->assertGuest();
});

test('quick sign-in is for guests only', function () {
    config(['app.demo_mode' => true]);
    demoUser('admin');
    $requester = User::factory()->requester()->create();

    $this->actingAs($requester)->post(route('demo.login', 'admin'))->assertRedirect();

    $this->assertAuthenticatedAs($requester);
});
