<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('units', \App\Livewire\Units::class)
    ->middleware(['auth', 'verified'])
    ->name('units');

Route::get('items', \App\Livewire\Items::class)
    ->middleware(['auth', 'verified'])
    ->name('items');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('invoices', \App\Livewire\InvoiceList::class)->name('invoices.list');
    Route::get('invoices/create', \App\Livewire\InvoiceCreate::class)->name('invoices.create');
    Route::get('invoices/return', \App\Livewire\InvoiceReturn::class)->name('invoices.return');
});

require __DIR__.'/auth.php';
Route::get('/pos', App\Livewire\CloudPos::class);

