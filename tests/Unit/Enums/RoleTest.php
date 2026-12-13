<?php

use App\Enums\Role;

test('agents and admins are staff, requesters are not', function () {
    expect(Role::Agent->isStaff())->toBeTrue()
        ->and(Role::Admin->isStaff())->toBeTrue()
        ->and(Role::Requester->isStaff())->toBeFalse();
});
