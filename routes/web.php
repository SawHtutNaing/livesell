<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('dashboard', \App\Livewire\Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

    use App\Livewire\Categories;

Route::get('/categories', Categories::class)->middleware(['auth'])->name('categories.index');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::get('database/download', [\App\Http\Controllers\DatabaseController::class, 'download'])
            ->middleware('can:manage-tenants')
            ->name('database.download');
        Route::post('database/reset', [\App\Http\Controllers\DatabaseController::class, 'resetData'])
            ->middleware('can:manage-users')
            ->name('database.reset');

        // Super admin: shop accounts (tenants)
        Route::get('tenants', \App\Livewire\Tenants::class)
            ->middleware('can:manage-tenants')
            ->name('tenants.index');
        Route::get('units', \App\Livewire\Units::class)
            ->middleware('can:manage-units')
            ->name('units');
    Route::get('items', \App\Livewire\Items::class)
        ->middleware('can:manage-items')
        ->name('items');

    // Invoice Routes
    Route::middleware('can:manage-invoices')->group(function () {
        Route::get('invoices', \App\Livewire\InvoiceList::class)->name('invoices.list');
        Route::get('invoices/create', \App\Livewire\InvoiceCreate::class)->name('invoices.create');
        Route::get('invoices/{invoice}/refund', \App\Livewire\InvoiceRefund::class)->name('invoices.refund');
        Route::get('invoices/{invoice}/edit', \App\Livewire\InvoiceEdit::class)->name('invoices.edit');
    });

    // Expense Group Routes
    Route::middleware('can:manage-expenses')->group(function () {
        Route::get('expense-groups', \App\Livewire\ExpenseGroups\ExpenseGroupList::class)->name('expense-groups.list');
        Route::get('expense-groups/create', \App\Livewire\ExpenseGroups\ExpenseGroupCreate::class)->name('expense-groups.create');
        Route::get('expense-groups/{expenseGroup}/edit', \App\Livewire\ExpenseGroups\ExpenseGroupEdit::class)->name('expense-groups.edit');
    });

    // Expense Detail Routes
    Route::middleware('can:manage-expenses')->group(function () {
        Route::get('expense-groups/{expenseGroup}/details', \App\Livewire\ExpenseDetails\ExpenseDetailList::class)->name('expense-groups.details.list');
        Route::get('expense-groups/{expenseGroup}/details/create', \App\Livewire\ExpenseDetails\ExpenseDetailCreate::class)->name('expense-groups.details.create');
        Route::get('expense-details/{expenseDetail}/edit', \App\Livewire\ExpenseDetails\ExpenseDetailEdit::class)->name('expense-details.edit');
    });

    // Reports
    Route::middleware('can:view-reports')->group(function () {
        Route::get('reports/inventory', \App\Livewire\Reports\InventoryReport::class)->name('reports.inventory');
        Route::get('reports/profit-loss', \App\Livewire\Reports\ProfitLossReport::class)->name('reports.profit-loss');
        Route::get('reports/townships', \App\Livewire\Reports\TownshipReport::class)->name('reports.townships');
        Route::get('reports/refunds', \App\Livewire\Reports\RefundReport::class)->name('reports.refunds');
    });
        Route::get('reports/top-sell', \App\Livewire\Reports\TopSellReport::class)->name('reports.top-sell');

    // User Management Routes
    Route::middleware('can:manage-users')->group(function () {
        Route::get('users', \App\Livewire\Users\UserList::class)->name('users.index');
        Route::get('users/create', \App\Livewire\Users\UserCreate::class)->name('users.create');
        Route::get('users/{user}/edit', \App\Livewire\Users\UserEdit::class)->name('users.edit');
    });

    // Settings Page
    Route::get('settings', \App\Livewire\Settings::class)
        ->middleware('can:manage-settings')
        ->name('settings');

    // Delivery Management
    Route::middleware('can:manage-deliveries')->group(function () {
        Route::get('deliveries', \App\Livewire\Deliveries\DeliveryList::class)->name('deliveries.index');
        Route::get('deliveries/create', \App\Livewire\Deliveries\DeliveryCreate::class)->name('deliveries.create');
        Route::get('deliveries/{delivery}/edit', \App\Livewire\Deliveries\DeliveryEdit::class)->name('deliveries.edit');
    });

    // Invoice Logs
    Route::get('invoice-logs', \App\Livewire\Logs\InvoiceLogs::class)
        ->middleware('can:view-logs')
        ->name('invoice-logs');

    // Owner Management
    Route::get('owners', \App\Livewire\Owners::class)
        ->middleware('can:manage-owners')
        ->name('owners.index');

    // Shop Management
    Route::get('shops', \App\Livewire\Shops::class)
        ->middleware('can:manage-shops')
        ->name('shops.index');

    // Township Management
    Route::get('townships', \App\Livewire\Townships::class)
        ->middleware('can:manage-townships')
        ->name('townships.index');

    // Payment Types (COD, prepaid transfer, ...)
    Route::get('payment-types', \App\Livewire\PaymentTypes::class)
        ->middleware('can:manage-payment-types')
        ->name('payment-types.index');

    // Buyer Management
    Route::get('buyers', \App\Livewire\Buyers::class)
        ->middleware('can:manage-buyers')
        ->name('buyers.index');
});
Route::get('/expenses/report', \App\Livewire\ExpenseReport::class)->middleware('auth')->name('expense_report');

require __DIR__.'/auth.php';
Route::get('/pos', App\Livewire\CloudPos::class)->middleware('auth');

use App\Livewire\ItemUnitPrices;

Route::get('/item-unit-prices', ItemUnitPrices::class)->middleware(['auth'])->name('item-unit-prices.index');
use App\Livewire\ItemLogs;

Route::get('/items/{item}/logs', ItemLogs::class)
    ->middleware(['auth', 'can:manage-items'])
    ->name('items.logs');
