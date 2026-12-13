<?php

use App\Models\Department;
use Illuminate\Support\Facades\App;

test('the department name follows the interface language', function () {
    $department = Department::factory()->create(['name_ar' => 'المالية', 'name_en' => 'Finance']);

    App::setLocale('ar');
    $arabic = $department->name();
    App::setLocale('en');
    $english = $department->name();

    expect($arabic)->toBe('المالية')
        ->and($english)->toBe('Finance');
});
