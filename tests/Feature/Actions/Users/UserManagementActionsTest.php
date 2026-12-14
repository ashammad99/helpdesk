<?php

use App\Actions\Tickets\AddTicketComment;
use App\Actions\Tickets\AssignTicket;
use App\Actions\Tickets\ChangeTicketStatus;
use App\Actions\Tickets\CreateTicket;
use App\Actions\Users\ChangeUserRole;
use App\Actions\Users\CreateUser;
use App\Actions\Users\DeactivateUser;
use App\Actions\Users\ReactivateUser;
use App\Enums\Locale;
use App\Enums\Role;
use App\Enums\TicketEvent;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

test('a new account gets its role and a password link, never a password chosen by the admin', function () {
    $user = app(CreateUser::class)->handle($this->admin, ' Reem Alotaibi ', 'Reem@Example.COM', Role::Agent, Locale::English);

    expect($user->name)->toBe('Reem Alotaibi')
        ->and($user->email)->toBe('reem@example.com')
        ->and($user->primaryRole())->toBe(Role::Agent)
        ->and($user->locale)->toBe(Locale::English)
        ->and($user->is_active)->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);
});

test('the password link email is in the recipient\'s language', function () {
    $user = app(CreateUser::class)->handle($this->admin, 'Reem', 'reem@example.com', Role::Requester, Locale::Arabic);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $mail = $notification->toMail($user);

        return $mail->subject === __('notifications.password_link.subject', [], 'ar')
            && $mail->actionUrl === route('password.reset', ['token' => $notification->token, 'email' => $user->email]);
    });
});

test('only admins can create accounts', function () {
    app(CreateUser::class)->handle(User::factory()->agent()->create(), 'X', 'x@example.com', Role::Admin, Locale::Arabic);
})->throws(AuthorizationException::class);

test('demoting an agent to requester returns their open tickets to the queue', function () {
    $agent = User::factory()->agent()->create();
    $open = Ticket::factory()->status(TicketStatus::InProgress)->assignedTo($agent)->create();
    $resolved = Ticket::factory()->resolved()->assignedTo($agent)->create();

    app(ChangeUserRole::class)->handle($this->admin, $agent, Role::Requester);

    expect($agent->fresh()->primaryRole())->toBe(Role::Requester)
        ->and($open->fresh()->assignee_id)->toBeNull()
        ->and($resolved->fresh()->assignee_id)->toBe($agent->id);
});

test('admins cannot change their own role', function () {
    app(ChangeUserRole::class)->handle($this->admin, $this->admin, Role::Requester);
})->throws(AuthorizationException::class);

test('deactivating a user keeps their tickets, comments and history, and frees their open tickets', function () {
    $agent = User::factory()->agent()->create();
    $requester = User::factory()->requester()->create();
    $ticket = app(CreateTicket::class)->handle($requester, 'Printer', 'Jammed');
    app(AssignTicket::class)->handle($agent, $ticket, $agent);
    app(AddTicketComment::class)->handle($agent, $ticket, 'On my way');
    $ownTicket = app(CreateTicket::class)->handle($agent, 'My monitor', 'Flickers');
    $activityBefore = $ticket->activities()->count();
    config(['session.driver' => 'database']);
    DB::table('sessions')->insert(['id' => 'agent-session', 'user_id' => $agent->id, 'payload' => '', 'last_activity' => time()]);

    $released = app(DeactivateUser::class)->handle($this->admin, $agent);

    $agent->refresh();
    expect($released)->toBe(1)
        ->and($agent->is_active)->toBeFalse()
        ->and(User::find($agent->id))->not->toBeNull()
        ->and($ticket->fresh()->assignee_id)->toBeNull()
        ->and($ticket->comments()->where('user_id', $agent->id)->count())->toBe(1)
        ->and($ownTicket->fresh()->requester_id)->toBe($agent->id)
        ->and($ticket->activities()->where('causer_id', $agent->id)->count())->toBeGreaterThan(0)
        ->and($ticket->activities()->count())->toBe($activityBefore + 1)
        ->and($ticket->activities()->latest('id')->first()->event)->toBe(TicketEvent::Assigned->value)
        ->and(DB::table('sessions')->where('user_id', $agent->id)->exists())->toBeFalse();
});

test('a deactivated user cannot sign in and a reactivated one can', function () {
    $user = User::factory()->requester()->create(['password' => Hash::make('secret-pass-123')]);

    app(DeactivateUser::class)->handle($this->admin, $user);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass-123']);
    $this->assertGuest();

    app(ReactivateUser::class)->handle($this->admin, $user->fresh());
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'secret-pass-123']);
    $this->assertAuthenticatedAs($user);
});

test('admins cannot deactivate themselves', function () {
    app(DeactivateUser::class)->handle($this->admin, $this->admin);
})->throws(AuthorizationException::class);

test('a deactivated user is not offered as an assignee', function () {
    $agent = User::factory()->agent()->create();
    app(DeactivateUser::class)->handle($this->admin, $agent);

    expect(User::query()->active()->staff()->pluck('id')->all())->toBe([$this->admin->id]);
});

test('changing the status of a ticket whose requester is deactivated still works', function () {
    $requester = User::factory()->requester()->create();
    $ticket = Ticket::factory()->for($requester, 'requester')->status(TicketStatus::Open)->create();
    app(DeactivateUser::class)->handle($this->admin, $requester);

    app(ChangeTicketStatus::class)->handle($this->admin, $ticket, TicketStatus::Resolved);

    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved);
});
