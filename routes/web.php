<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\UpdateLocaleController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::put('locale', UpdateLocaleController::class)
    ->middleware('throttle:30,1')
    ->name('locale.update');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::livewire('queue', 'pages::tickets.queue')->name('tickets.queue');
    Route::livewire('tickets', 'pages::tickets.index')->name('tickets.index');
    Route::livewire('tickets/create', 'pages::tickets.create')->name('tickets.create');
    Route::livewire('tickets/{ticket:reference}', 'pages::tickets.show')->name('tickets.show');

    Route::get('attachments/{attachment}', AttachmentController::class)->name('attachments.show');
});

require __DIR__.'/settings.php';
