<?php

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Department;
use App\Models\SlaPolicy;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role as RoleModel;

test('the reference data is seeded', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Department::count())->toBe(3)
        ->and(Category::count())->toBe(8)
        ->and(RoleModel::pluck('name')->sort()->values()->all())->toBe(['admin', 'agent', 'requester']);
});

test('every priority gets an SLA policy with response due before resolution', function () {
    $this->seed(DatabaseSeeder::class);

    foreach (TicketPriority::cases() as $priority) {
        $policy = SlaPolicy::forPriority($priority);

        expect($policy)->not->toBeNull()
            ->and($policy->response_minutes)->toBeLessThan($policy->resolution_minutes);
    }
});

test('seeding twice does not duplicate anything', function () {
    $this->seed(DatabaseSeeder::class);

    $this->seed(DatabaseSeeder::class);

    expect(Department::count())->toBe(3)
        ->and(Category::count())->toBe(8)
        ->and(SlaPolicy::count())->toBe(count(TicketPriority::cases()))
        ->and(RoleModel::count())->toBe(count(Role::cases()));
});
