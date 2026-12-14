<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    config(['mail.default' => 'array']);
});

test('it creates an active administrator and emails them a password link', function () {
    $this->artisan('users:create-admin', ['--name' => ' IT Admin ', '--email' => 'IT-Admin@Example.com', '--locale' => 'en'])
        ->expectsOutputToContain(__('admin.create_admin.created', ['email' => 'it-admin@example.com']))
        ->assertSuccessful();

    $admin = User::sole();
    expect($admin->name)->toBe('IT Admin')
        ->and($admin->email)->toBe('it-admin@example.com')
        ->and($admin->primaryRole())->toBe(Role::Admin)
        ->and($admin->is_active)->toBeTrue()
        ->and($admin->locale)->toBe(Locale::English);

    Notification::assertSentTo($admin, ResetPassword::class);
});

test('it asks for the name and email when they are not given', function () {
    $this->artisan('users:create-admin')
        ->expectsQuestion(__('admin.create_admin.name'), 'Noura Alharbi')
        ->expectsQuestion(__('admin.create_admin.email'), 'noura@example.com')
        ->assertSuccessful();

    $admin = User::sole();
    expect($admin->email)->toBe('noura@example.com')
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->locale)->toBe(Locale::default());
});

test('an email that already has an account is rejected', function () {
    $existing = User::factory()->requester()->create(['email' => 'taken@example.com']);

    $this->artisan('users:create-admin', ['--name' => 'Someone', '--email' => 'Taken@example.com'])
        ->assertExitCode(2);

    expect(User::count())->toBe(1)
        ->and($existing->fresh()->isAdmin())->toBeFalse();
    Notification::assertNothingSent();
});

test('invalid input is rejected without creating an account', function (array $options) {
    $this->artisan('users:create-admin', $options)->assertExitCode(2);

    expect(User::count())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'invalid email' => [['--name' => 'IT Admin', '--email' => 'not-an-email']],
    'unsupported locale' => [['--name' => 'IT Admin', '--email' => 'it@example.com', '--locale' => 'fr']],
    'name too long' => [['--name' => str_repeat('a', 256), '--email' => 'it@example.com']],
]);

test('it warns that the link was only logged when mail goes to the log', function () {
    config(['mail.default' => 'log']);

    $this->artisan('users:create-admin', ['--name' => 'IT Admin', '--email' => 'it@example.com'])
        ->expectsOutputToContain('storage/logs/laravel.log')
        ->assertSuccessful();
});
