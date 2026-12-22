<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    // Fortify после входа/регистрации ведёт на /dashboard — разводим по ролям
    Route::get('dashboard', fn () => redirect()->route(
        auth()->user()->isAdmin() ? 'admin.repairs' : 'repairs.index'
    ))->name('dashboard');

    Route::middleware('user')->group(function () {
        Route::livewire('repairs', 'pages::repairs.index')->name('repairs.index');
        Route::livewire('repairs/create', 'pages::repairs.create')->name('repairs.create');
    });

    Route::middleware('admin')->group(function () {
        Route::livewire('admin/repairs', 'pages::admin.repairs')->name('admin.repairs');
    });
});

require __DIR__.'/settings.php';
