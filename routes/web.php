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
    Route::get('invoices/{invoice}/edit', \App\Livewire\InvoiceEdit::class)->name('invoices.edit');

    // Expense Group Routes
    Route::get('expense-groups', \App\Livewire\ExpenseGroups\ExpenseGroupList::class)->name('expense-groups.list');
    Route::get('expense-groups/create', \App\Livewire\ExpenseGroups\ExpenseGroupCreate::class)->name('expense-groups.create');
    Route::get('expense-groups/{expenseGroup}/edit', \App\Livewire\ExpenseGroups\ExpenseGroupEdit::class)->name('expense-groups.edit');

    // Expense Detail Routes
    Route::get('expense-groups/{expenseGroup}/details', \App\Livewire\ExpenseDetails\ExpenseDetailList::class)->name('expense-groups.details.list');
    Route::get('expense-groups/{expenseGroup}/details/create', \App\Livewire\ExpenseDetails\ExpenseDetailCreate::class)->name('expense-groups.details.create');
    Route::get('expense-details/{expenseDetail}/edit', \App\Livewire\ExpenseDetails\ExpenseDetailEdit::class)->name('expense-details.edit');

    // Reports
    Route::get('reports/inventory', \App\Livewire\Reports\InventoryReport::class)->name('reports.inventory');
    Route::get('reports/top-sell', \App\Livewire\Reports\TopSellReport::class)->name('reports.top-sell');
    Route::get('reports/profit-loss', \App\Livewire\Reports\ProfitLossReport::class)->name('reports.profit-loss');

    // User Management
    Route::get('users', \App\Livewire\Users\UserList::class)->name('users.index');
    Route::get('users/create', \App\Livewire\Users\UserCreate::class)->name('users.create');
    Route::get('users/{user}/edit', \App\Livewire\Users\UserEdit::class)->name('users.edit');
});

require __DIR__.'/auth.php';
Route::get('/pos', App\Livewire\CloudPos::class);

