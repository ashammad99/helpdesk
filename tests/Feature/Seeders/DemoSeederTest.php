<?php

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    config(['app.demo_mode' => true]);
    $this->freezeTime();
});

test('demo mode seeds the demo people with their roles', function () {
    $this->seed(DatabaseSeeder::class);

    $countByRole = fn (Role $role) => User::query()->get()->filter(fn (User $user) => $user->primaryRole() === $role)->count();

    expect($countByRole(Role::Admin))->toBe(1)
        ->and($countByRole(Role::Agent))->toBe(3)
        ->and($countByRole(Role::Requester))->toBe(10);

    foreach (config('app.demo_accounts') as $role => $email) {
        $user = User::where('email', $email)->sole();
        expect($user->primaryRole())->toBe(Role::from($role))
            ->and($user->is_active)->toBeTrue();
    }
});

test('the demo tickets tell a consistent story', function () {
    Notification::fake();
    $this->seed(DatabaseSeeder::class);

    $tickets = Ticket::all();
    $references = $tickets->sortBy('id')->pluck('reference')->all();

    expect($tickets)->toHaveCount(60)
        ->and($tickets->pluck('status')->unique()->count())->toBe(count(TicketStatus::cases()))
        ->and($references[0])->toEndWith('00001')
        ->and(array_unique($references))->toHaveCount(60)
        ->and(TicketComment::where('is_internal', true)->exists())->toBeTrue()
        ->and(TicketComment::where('is_internal', false)->exists())->toBeTrue()
        ->and($tickets->filter(fn (Ticket $t) => $t->created_at->greaterThan(now()))->count())->toBe(0);

    foreach ($tickets->where('status', TicketStatus::Closed) as $ticket) {
        expect($ticket->closed_at->greaterThanOrEqualTo($ticket->resolved_at->addDays(7)))->toBeTrue();
    }
    foreach ($tickets->where('status', TicketStatus::Resolved) as $ticket) {
        expect($ticket->resolved_at->greaterThan(now()->subDays(7)))->toBeTrue();
    }

    expect(Activity::query()->where('log_name', 'ticket')->whereNull('causer_id')->exists())->toBeTrue();
    Notification::assertNothingSent();
});

test('a former employee is deactivated but keeps their tickets', function () {
    $this->seed(DatabaseSeeder::class);

    $leaver = User::where('is_active', false)->sole();

    expect($leaver->primaryRole())->toBe(Role::Requester)
        ->and(Ticket::where('requester_id', $leaver->id)->exists())->toBeTrue();
});

test('the seeder puts the clock back and is safe to run twice', function () {
    $before = now();
    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(now()->equalTo($before))->toBeTrue()
        ->and(Ticket::count())->toBe(60)
        ->and(User::count())->toBe(14);
});

test('without demo mode only reference data is seeded', function () {
    config(['app.demo_mode' => false]);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0)
        ->and(Ticket::count())->toBe(0);
});
