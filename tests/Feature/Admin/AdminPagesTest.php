<?php

use App\Enums\Role;
use App\Enums\TicketPriority;
use App\Models\Category;
use App\Models\Department;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use Livewire\Livewire;

dataset('admin pages', [
    'users' => 'admin.users',
    'categories' => 'admin.categories',
    'departments' => 'admin.departments',
    'sla policies' => 'admin.sla-policies',
]);

test('admin pages are for admins only', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->requester()->create())->get(route($route))->assertForbidden();
    $this->actingAs(User::factory()->agent()->create())->get(route($route))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route($route))->assertOk();
})->with('admin pages');

test('the administration menu is shown to admins only', function () {
    $this->actingAs(User::factory()->agent()->create())->get(route('dashboard'))->assertDontSee(route('admin.users'));
    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertSee(route('admin.users'));
});

describe('categories', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    test('an admin adds and edits a category', function () {
        Livewire::test('pages::admin.categories')
            ->call('create')
            ->set('name_ar', 'الطابعات')
            ->set('name_en', 'Printers')
            ->set('default_priority', 'high')
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name_en', 'Printers')->sole();
        expect($category->default_priority)->toBe(TicketPriority::High);

        Livewire::test('pages::admin.categories')
            ->call('edit', $category->id)
            ->assertSet('name_ar', 'الطابعات')
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();

        expect($category->fresh()->is_active)->toBeFalse();
    });

    test('names are required, unique and the priority must be valid', function () {
        Category::factory()->create(['name_en' => 'Network']);

        Livewire::test('pages::admin.categories')
            ->call('create')
            ->set('name_ar', '')
            ->set('name_en', 'Network')
            ->set('default_priority', 'urgent')
            ->call('save')
            ->assertHasErrors(['name_ar' => 'required', 'name_en' => 'unique', 'default_priority']);
    });

    test('an unused category can be deleted; one with tickets cannot', function () {
        $unused = Category::factory()->create();
        $used = Category::factory()->create();
        Ticket::factory()->create(['category_id' => $used->id])->delete();

        Livewire::test('pages::admin.categories')
            ->call('delete', $unused->id)
            ->call('delete', $used->id);

        expect(Category::find($unused->id))->toBeNull()
            ->and(Category::find($used->id))->not->toBeNull();
    });
});

describe('departments', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    test('an admin adds a department', function () {
        Livewire::test('pages::admin.departments')
            ->call('create')
            ->set('name_ar', 'المالية')
            ->set('name_en', 'Finance')
            ->call('save')
            ->assertHasNoErrors();

        expect(Department::where('name_en', 'Finance')->exists())->toBeTrue();
    });

    test('a department with users cannot be deleted', function () {
        $department = Department::factory()->create();
        User::factory()->create(['department_id' => $department->id]);
        $empty = Department::factory()->create();

        Livewire::test('pages::admin.departments')
            ->call('delete', $department->id)
            ->call('delete', $empty->id);

        expect(Department::find($department->id))->not->toBeNull()
            ->and(Department::find($empty->id))->toBeNull();
    });
});

describe('SLA policies', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

    test('every priority is listed and a missing policy can be created', function () {
        Livewire::test('pages::admin.sla-policies')
            ->assertSee(__('admin.sla.not_set'))
            ->call('edit', 'critical')
            ->set('response_minutes', '30')
            ->set('resolution_minutes', '240')
            ->call('save')
            ->assertHasNoErrors();

        expect(SlaPolicy::forPriority(TicketPriority::Critical)?->resolution_minutes)->toBe(240);
    });

    test('an existing policy is updated, and resolution cannot be sooner than first response', function () {
        SlaPolicy::factory()->create(['priority' => TicketPriority::Low, 'response_minutes' => 480, 'resolution_minutes' => 2880]);

        Livewire::test('pages::admin.sla-policies')
            ->call('edit', 'low')
            ->assertSet('resolution_minutes', '2880')
            ->set('resolution_minutes', '60')
            ->call('save')
            ->assertHasErrors(['resolution_minutes' => 'gte'])
            ->set('resolution_minutes', '4320')
            ->call('save')
            ->assertHasNoErrors();

        expect(SlaPolicy::count())->toBe(1)
            ->and(SlaPolicy::forPriority(TicketPriority::Low)?->resolution_minutes)->toBe(4320);
    });
});

test('admin page actions are refused once the user is no longer an admin', function (string $method) {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name_en' => 'Original']);
    $this->actingAs($admin);

    $page = Livewire::test('pages::admin.categories')
        ->set('editingId', $category->id)
        ->set('name_ar', 'x')
        ->set('name_en', 'Changed');
    $admin->assignPrimaryRole(Role::Agent);

    $page->call($method, $category->id)->assertForbidden();

    expect($category->fresh())->not->toBeNull()
        ->and($category->fresh()->name_en)->toBe('Original');
})->with(['save', 'delete']);
