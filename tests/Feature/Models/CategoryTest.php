<?php

use App\Models\Category;
use Illuminate\Support\Facades\App;

test('the category name follows the interface language', function () {
    $category = Category::factory()->create(['name_ar' => 'الشبكة', 'name_en' => 'Network']);

    App::setLocale('ar');
    $arabic = $category->name();
    App::setLocale('en');
    $english = $category->name();

    expect($arabic)->toBe('الشبكة')
        ->and($english)->toBe('Network');
});

test('the active scope hides retired categories', function () {
    $active = Category::factory()->create();
    Category::factory()->inactive()->create();

    expect(Category::active()->pluck('id')->all())->toBe([$active->id]);
});
