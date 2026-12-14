<?php

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create(['name' => 'Admin Omar']);
    $this->actingAs($this->admin);
});

test('an admin creates a user, who receives a password link', function () {
    $department = Department::factory()->create();

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', 'Fahad Alshehri')
        ->set('email', ' Fahad@Example.com ')
        ->set('userRole', 'agent')
        ->set('locale', 'en')
        ->set('department_id', (string) $department->id)
        ->call('save')
        ->assertHasNoErrors();

    $user = User::where('email', 'fahad@example.com')->sole();
    expect($user->primaryRole())->toBe(Role::Agent)
        ->and($user->department_id)->toBe($department->id);
    Notification::assertSentTo($user, ResetPassword::class);
});

test('the form is validated', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::test('pages::admin.users')
        ->call('create')
        ->set('name', '')
        ->set('email', 'TAKEN@example.com')
        ->set('userRole', 'superuser')
        ->set('locale', 'fr')
        ->set('department_id', '999')
        ->call('save')
        ->assertHasErrors(['name', 'email' => 'unique', 'userRole', 'locale', 'department_id']);
});

test('an admin edits a user and changes their role', function () {
    $user = User::factory()->requester()->create();

    Livewire::test('pages::admin.users')
        ->call('edit', $user->id)
        ->assertSet('userRole', 'requester')
        ->set('name', 'New Name')
        ->set('userRole', 'agent')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->fresh()->name)->toBe('New Name')
        ->and($user->fresh()->primaryRole())->toBe(Role::Agent);
});

test('an admin cannot change their own role through the form', function () {
    Livewire::test('pages::admin.users')
        ->call('edit', $this->admin->id)
        ->set('userRole', 'requester')
        ->call('save')
        ->assertForbidden();

    expect($this->admin->fresh()->isAdmin())->toBeTrue();
});

test('deactivate and reactivate from the list', function () {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->status(TicketStatus::Open)->assignedTo($agent)->create();

    Livewire::test('pages::admin.users')
        ->assertSeeHtml("data-test=\"deactivate-{$agent->id}\"")
        ->assertDontSeeHtml("data-test=\"deactivate-{$this->admin->id}\"")
        ->call('deactivate', $agent->id)
        ->assertSeeHtml("data-test=\"reactivate-{$agent->id}\"");

    expect($agent->fresh()->is_active)->toBeFalse()
        ->and($ticket->fresh()->assignee_id)->toBeNull();

    Livewire::test('pages::admin.users')->call('reactivate', $agent->id);

    expect($agent->fresh()->is_active)->toBeTrue();
});

test('an admin cannot deactivate themselves even when calling the action', function () {
    Livewire::test('pages::admin.users')->call('deactivate', $this->admin->id)->assertForbidden();

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

test('the list filters by search, role and status', function () {
    User::factory()->agent()->create(['name' => 'Agent Lina']);
    User::factory()->requester()->inactive()->create(['name' => 'Former Majed']);

    Livewire::test('pages::admin.users')
        ->set('search', 'lina')->assertSee('Agent Lina')->assertDontSee('Former Majed')
        ->set('search', '')->set('role', 'requester')->assertSee('Former Majed')->assertDontSee('Agent Lina')
        ->set('role', '')->set('status', 'inactive')->assertSee('Former Majed')->assertDontSee('Agent Lina');
});

test('the admin resends a password link', function () {
    $user = User::factory()->requester()->create();

    Livewire::test('pages::admin.users')->call('sendPasswordLink', $user->id)->assertHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});
