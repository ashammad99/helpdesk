<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\UpdateLocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::put('locale', UpdateLocaleController::class)
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::post('demo-login/{role}', DemoLoginController::class)
    ->middleware(['guest', 'throttle:20,1'])
    ->name('demo.login');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');

    Route::livewire('queue', 'pages::tickets.queue')->name('tickets.queue');
    Route::livewire('tickets', 'pages::tickets.index')->name('tickets.index');
    Route::livewire('tickets/create', 'pages::tickets.create')->name('tickets.create');
    Route::livewire('tickets/{ticket:reference}', 'pages::tickets.show')->name('tickets.show');

    Route::get('attachments/{attachment}', AttachmentController::class)->name('attachments.show');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::livewire('users', 'pages::admin.users')->name('users');
        Route::livewire('categories', 'pages::admin.categories')->name('categories');
        Route::livewire('departments', 'pages::admin.departments')->name('departments');
        Route::livewire('sla-policies', 'pages::admin.sla-policies')->name('sla-policies');
    });
});

require __DIR__.'/settings.php';
