<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\SlaPolicy;
use App\Models\User;

dataset('reference data', [
    'categories' => fn () => Category::factory()->create(),
    'departments' => fn () => Department::factory()->create(),
    'sla policies' => fn () => SlaPolicy::factory()->create(),
]);

test('only admins manage reference data', function ($model) {
    $admin = User::factory()->admin()->create();
    $agent = User::factory()->agent()->create();
    $requester = User::factory()->requester()->create();

    foreach (['view', 'update', 'delete'] as $ability) {
        expect($admin->can($ability, $model))->toBeTrue()
            ->and($agent->can($ability, $model))->toBeFalse()
            ->and($requester->can($ability, $model))->toBeFalse();
    }

    foreach (['viewAny', 'create'] as $ability) {
        expect($admin->can($ability, $model::class))->toBeTrue()
            ->and($agent->can($ability, $model::class))->toBeFalse();
    }
})->with('reference data');

test('a deactivated admin cannot manage reference data', function ($model) {
    expect(User::factory()->admin()->inactive()->create()->can('update', $model))->toBeFalse();
})->with('reference data');

describe('users', function () {
    beforeEach(function () {
        $this->admin = User::factory()->admin()->create();
        $this->agent = User::factory()->agent()->create();
    });

    test('only admins manage users', function () {
        $requester = User::factory()->requester()->create();

        expect($this->admin->can('viewAny', User::class))->toBeTrue()
            ->and($this->admin->can('update', $requester))->toBeTrue()
            ->and($this->admin->can('changeRole', $requester))->toBeTrue()
            ->and($this->agent->can('viewAny', User::class))->toBeFalse()
            ->and($this->agent->can('update', $requester))->toBeFalse()
            ->and($this->agent->can('changeRole', $requester))->toBeFalse()
            ->and($this->agent->can('deactivate', $requester))->toBeFalse();
    });

    test('admins deactivate active users and reactivate inactive ones', function () {
        $inactive = User::factory()->requester()->inactive()->create();

        expect($this->admin->can('deactivate', $this->agent))->toBeTrue()
            ->and($this->admin->can('reactivate', $this->agent))->toBeFalse()
            ->and($this->admin->can('reactivate', $inactive))->toBeTrue()
            ->and($this->admin->can('deactivate', $inactive))->toBeFalse();
    });

    test('an admin cannot deactivate themselves or change their own role', function () {
        expect($this->admin->can('deactivate', $this->admin))->toBeFalse()
            ->and($this->admin->can('changeRole', $this->admin))->toBeFalse();
    });

    test('nobody can delete a user', function () {
        expect($this->admin->can('delete', $this->agent))->toBeFalse();
    });
});
