<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;

test('the primary role is the most privileged role a user holds', function () {
    $user = User::factory()->requester()->agent()->create();

    expect($user->primaryRole())->toBe(Role::Agent);
});

test('a user without a role has no primary role and is not staff', function () {
    $user = User::factory()->create();

    expect($user->primaryRole())->toBeNull()
        ->and($user->isStaff())->toBeFalse();
});

test('agents and admins are staff, requesters are not', function () {
    expect(User::factory()->agent()->create()->isStaff())->toBeTrue()
        ->and(User::factory()->admin()->create()->isStaff())->toBeTrue()
        ->and(User::factory()->requester()->create()->isStaff())->toBeFalse();
});

test('users can be queried by role', function () {
    $agent = User::factory()->agent()->create();
    User::factory()->requester()->create();

    expect(User::role(Role::Agent->value)->pluck('id')->all())->toBe([$agent->id]);
});

test('the active scope excludes deactivated users', function () {
    $active = User::factory()->create();
    User::factory()->inactive()->create();

    expect(User::active()->pluck('id')->all())->toBe([$active->id]);
});

test('deleting a department keeps its users and clears their department', function () {
    $department = Department::factory()->create();
    $user = User::factory()->for($department)->create();

    $department->delete();

    $this->assertModelExists($user);
    expect($user->refresh()->department_id)->toBeNull();
});

test('the staff scope returns agents and admins, even before every role exists', function () {
    $agent = User::factory()->agent()->create();
    User::factory()->requester()->create();
    User::factory()->create();

    expect(User::query()->staff()->pluck('id')->all())->toBe([$agent->id]);
});
