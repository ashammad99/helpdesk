<?php

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

dataset('work abilities', ['changeStatus', 'changePriority', 'assign', 'comment', 'addInternalNote']);

describe('requester', function () {
    beforeEach(function () {
        $this->requester = User::factory()->requester()->create();
        $this->own = Ticket::factory()->for($this->requester, 'requester')->create();
    });

    test('sees only their own tickets', function () {
        $other = Ticket::factory()->create();

        expect($this->requester->can('view', $this->own))->toBeTrue()
            ->and($this->requester->can('view', $other))->toBeFalse()
            ->and(Ticket::visibleTo($this->requester)->pluck('id')->all())->toBe([$this->own->id]);
    });

    test('comments on their own open ticket but not on others or closed ones', function () {
        $closed = Ticket::factory()->for($this->requester, 'requester')->closed()->create();

        expect($this->requester->can('comment', $this->own))->toBeTrue()
            ->and($this->requester->can('comment', Ticket::factory()->create()))->toBeFalse()
            ->and($this->requester->can('comment', $closed))->toBeFalse();
    });

    test('cannot work their own ticket or read internal notes', function (string $ability) {
        expect($this->requester->can($ability, $this->own))->toBeFalse()
            ->and($this->requester->can('viewInternalNotes', $this->own))->toBeFalse();
    })->with(['changeStatus', 'changePriority', 'assign', 'addInternalNote']);

    test('reopens only their own resolved ticket', function () {
        $resolved = Ticket::factory()->for($this->requester, 'requester')->resolved()->create();
        $closed = Ticket::factory()->for($this->requester, 'requester')->closed()->create();
        $othersResolved = Ticket::factory()->resolved()->create();

        expect($this->requester->can('reopen', $resolved))->toBeTrue()
            ->and($this->requester->can('reopen', $this->own))->toBeFalse()
            ->and($this->requester->can('reopen', $closed))->toBeFalse()
            ->and($this->requester->can('reopen', $othersResolved))->toBeFalse();
    });
});

describe('agent', function () {
    beforeEach(function () {
        $this->agent = User::factory()->agent()->create();
    });

    test('views every ticket and its internal notes', function () {
        $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();

        expect($this->agent->can('view', $ticket))->toBeTrue()
            ->and($this->agent->can('viewInternalNotes', $ticket))->toBeTrue()
            ->and(Ticket::visibleTo($this->agent)->count())->toBe(1);
    });

    test('works unassigned tickets and their own', function (string $ability) {
        expect($this->agent->can($ability, Ticket::factory()->create()))->toBeTrue()
            ->and($this->agent->can($ability, Ticket::factory()->assignedTo($this->agent)->create()))->toBeTrue();
    })->with('work abilities');

    test("cannot work another agent's ticket", function (string $ability) {
        $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();

        expect($this->agent->can($ability, $ticket))->toBeFalse();
    })->with('work abilities');

    test('cannot delete tickets or reopen as a requester', function () {
        $resolved = Ticket::factory()->resolved()->assignedTo($this->agent)->create();

        expect($this->agent->can('delete', $resolved))->toBeFalse()
            ->and($this->agent->can('reopen', $resolved))->toBeFalse();
    });
});

describe('admin', function () {
    test("works any ticket, including another agent's", function (string $ability) {
        $ticket = Ticket::factory()->assignedTo(User::factory()->agent()->create())->create();

        expect(User::factory()->admin()->create()->can($ability, $ticket))->toBeTrue();
    })->with('work abilities');

    test('soft-deletes and restores tickets but never force-deletes them', function () {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->create();

        expect($admin->can('delete', $ticket))->toBeTrue()
            ->and($admin->can('restore', $ticket))->toBeTrue()
            ->and($admin->can('forceDelete', $ticket))->toBeFalse();
    });
});

test('a closed ticket is read-only for everyone', function (string $ability) {
    $admin = User::factory()->admin()->create();
    $ticket = Ticket::factory()->closed()->create();

    expect($admin->can('view', $ticket))->toBeTrue()
        ->and($admin->can($ability, $ticket))->toBeFalse();
})->with('work abilities');

test('a deactivated user can do nothing, even an admin', function () {
    $admin = User::factory()->admin()->inactive()->create();
    $ticket = Ticket::factory()->create();

    expect($admin->can('view', $ticket))->toBeFalse()
        ->and($admin->can('viewAny', Ticket::class))->toBeFalse()
        ->and($admin->can('changeStatus', $ticket))->toBeFalse();
});

test('a user without a role cannot list or create tickets', function () {
    $user = User::factory()->create();

    expect($user->can('viewAny', Ticket::class))->toBeFalse()
        ->and($user->can('create', Ticket::class))->toBeFalse();
});

test('only staff can open the queue', function () {
    expect(User::factory()->requester()->create()->can('viewQueue', Ticket::class))->toBeFalse()
        ->and(User::factory()->agent()->create()->can('viewQueue', Ticket::class))->toBeTrue()
        ->and(User::factory()->admin()->create()->can('viewQueue', Ticket::class))->toBeTrue()
        ->and(User::factory()->admin()->inactive()->create()->can('viewQueue', Ticket::class))->toBeFalse();
});

test('any role can create tickets', function (string $state) {
    expect(User::factory()->{$state}()->create()->can('create', Ticket::class))->toBeTrue();
})->with(['requester', 'agent', 'admin']);

test('a ticket in any active status can be worked by its agent', function (TicketStatus $status) {
    $agent = User::factory()->agent()->create();
    $ticket = Ticket::factory()->status($status)->assignedTo($agent)->create();

    expect($agent->can('changeStatus', $ticket))->toBeTrue();
})->with(fn () => array_filter(TicketStatus::cases(), fn (TicketStatus $s) => $s !== TicketStatus::Closed));
