<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// English / Myanmar screen language
Route::get('locale/{locale}', \App\Http\Controllers\LocaleController::class)->name('locale.switch');

Route::get('dashboard', \App\Livewire\Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

    use App\Livewire\Categories;

Route::get('/categories', Categories::class)->middleware(['auth', 'can:categories.list'])->name('categories.index');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

    Route::middleware(['auth', 'verified'])->group(function () {
        Route::post('database/reset', [\App\Http\Controllers\DatabaseController::class, 'resetData'])
            ->middleware('can:manage-users')
            ->name('database.reset');

        // Super admin: shop accounts (tenants)
        Route::get('tenants', \App\Livewire\Tenants::class)
            ->middleware('can:manage-tenants')
            ->name('tenants.index');
        Route::get('ai-settings', \App\Livewire\AiSettings::class)
            ->middleware('can:manage-tenants')
            ->name('ai-settings');
        Route::get('units', \App\Livewire\Units::class)
            ->middleware('can:units.list')
            ->name('units');
    Route::get('items', \App\Livewire\Items::class)
        ->middleware('can:items.list')
        ->name('items');
    Route::get('items/create', \App\Livewire\ItemCreate::class)
        ->middleware('can:items.create')
        ->name('items.create');

    // Invoice Routes
    Route::middleware('can:invoices.list')->group(function () {
        Route::get('invoices', \App\Livewire\InvoiceList::class)->name('invoices.list');
        Route::get('invoices/create', \App\Livewire\InvoiceCreate::class)->name('invoices.create');
        Route::get('invoices/{invoice}/refund', \App\Livewire\InvoiceRefund::class)->name('invoices.refund');
        Route::get('invoices/{invoice}/edit', \App\Livewire\InvoiceEdit::class)->name('invoices.edit');
    });

    // Expense Group Routes
    Route::middleware('can:expenses.list')->group(function () {
        Route::get('expense-groups', \App\Livewire\ExpenseGroups\ExpenseGroupList::class)->name('expense-groups.list');
        Route::get('expense-groups/create', \App\Livewire\ExpenseGroups\ExpenseGroupCreate::class)->name('expense-groups.create');
        Route::get('expense-groups/{expenseGroup}/edit', \App\Livewire\ExpenseGroups\ExpenseGroupEdit::class)->name('expense-groups.edit');
    });

    // Expense Detail Routes
    Route::middleware('can:expenses.list')->group(function () {
        Route::get('expense-groups/{expenseGroup}/details', \App\Livewire\ExpenseDetails\ExpenseDetailList::class)->name('expense-groups.details.list');
        Route::get('expense-groups/{expenseGroup}/details/create', \App\Livewire\ExpenseDetails\ExpenseDetailCreate::class)->name('expense-groups.details.create');
        Route::get('expense-details/{expenseDetail}/edit', \App\Livewire\ExpenseDetails\ExpenseDetailEdit::class)->name('expense-details.edit');
    });

    // Reports
    Route::get('reports/inventory', \App\Livewire\Reports\InventoryReport::class)->middleware('can:inventory_report.list')->name('reports.inventory');
    Route::get('reports/profit-loss', \App\Livewire\Reports\ProfitLossReport::class)->middleware('can:profit_loss_report.list')->name('reports.profit-loss');
    Route::get('reports/townships', \App\Livewire\Reports\TownshipReport::class)->middleware('can:township_report.list')->name('reports.townships');
    Route::get('reports/dead-stock', \App\Livewire\Reports\DeadStockReport::class)->middleware('can:dead_stock_report.list')->name('reports.dead-stock');
    Route::get('reports/refunds', \App\Livewire\Reports\RefundReport::class)->middleware('can:refund_report.list')->name('reports.refunds');
    Route::get('reports/top-sell', \App\Livewire\Reports\TopSellReport::class)->middleware('can:top_sell_report.list')->name('reports.top-sell');

    // User Management Routes
    Route::middleware('can:manage-users')->group(function () {
        Route::get('users', \App\Livewire\Users\UserList::class)->name('users.index');
        Route::get('users/create', \App\Livewire\Users\UserCreate::class)->name('users.create');
        Route::get('users/{user}/edit', \App\Livewire\Users\UserEdit::class)->name('users.edit');
        Route::get('permissions', \App\Livewire\RolePermissions::class)->name('permissions.index');
    });

    // Settings Page
    Route::get('settings', \App\Livewire\Settings::class)
        ->middleware('can:settings.list')
        ->name('settings');

    // Delivery Management
    Route::middleware('can:deliveries.list')->group(function () {
        Route::get('deliveries', \App\Livewire\Deliveries\DeliveryList::class)->name('deliveries.index');
        Route::get('deliveries/create', \App\Livewire\Deliveries\DeliveryCreate::class)->name('deliveries.create');
        Route::get('deliveries/{delivery}/edit', \App\Livewire\Deliveries\DeliveryEdit::class)->name('deliveries.edit');
    });

    // Invoice Logs
    Route::get('invoice-logs', \App\Livewire\Logs\InvoiceLogs::class)
        ->middleware('can:invoice_logs.list')
        ->name('invoice-logs');

    // Shop Management
    Route::get('shops', \App\Livewire\Shops::class)
        ->middleware('can:shops.list')
        ->name('shops.index');

    // Township Management
    Route::get('townships', \App\Livewire\Townships::class)
        ->middleware('can:townships.list')
        ->name('townships.index');

    // Payment Types (COD, prepaid transfer, ...)
    Route::get('payment-types', \App\Livewire\PaymentTypes::class)
        ->middleware('can:payment_types.list')
        ->name('payment-types.index');

    // Credit: receivables (customers owe), suppliers, purchases and payables (shop owes)
    Route::get('receivables', \App\Livewire\Credit\Receivables::class)->middleware('can:receivables.list')->name('receivables.index');
    Route::get('payables', \App\Livewire\Credit\Payables::class)->middleware('can:payables.list')->name('payables.index');
    Route::get('suppliers', \App\Livewire\Credit\Suppliers::class)->middleware('can:suppliers.list')->name('suppliers.index');
    Route::get('settings/menu', \App\Livewire\SidebarMenu::class)->middleware('can:settings.edit')->name('menu.edit');
    Route::get('labels', \App\Livewire\Labels::class)->middleware('can:labels.list')->name('labels.index');
    Route::get('purchases', \App\Livewire\Credit\Purchases::class)->middleware('can:purchases.list')->name('purchases.index');
    Route::get('purchases/{purchase}/edit', \App\Livewire\Credit\PurchaseEdit::class)->middleware('can:purchases.edit')->name('purchases.edit');
    Route::get('purchases/create', \App\Livewire\Credit\PurchaseCreate::class)->middleware('can:purchases.create')->name('purchases.create');

    // Buyer Management
    Route::get('buyers', \App\Livewire\Buyers::class)
        ->middleware('can:buyers.list')
        ->name('buyers.index');
});
Route::get('/expenses/report', \App\Livewire\ExpenseReport::class)->middleware(['auth', 'can:expense_report.list'])->name('expense_report');

require __DIR__.'/auth.php';
Route::get('/pos', App\Livewire\CloudPos::class)->middleware('auth');

use App\Livewire\ItemUnitPrices;

Route::get('/item-unit-prices', ItemUnitPrices::class)->middleware(['auth', 'can:item_unit_prices.list'])->name('item-unit-prices.index');
use App\Livewire\ItemLogs;

Route::get('/items/{item}/logs', ItemLogs::class)
    ->middleware(['auth', 'can:items.list'])
    ->name('items.logs');

// An item's sizes / colours (stock, barcode, cost, price for each)
Route::get('items/{item}/variants', \App\Livewire\ItemVariants::class)
    ->middleware(['auth', 'can:items.edit'])
    ->name('items.variants');

// Telegram (only when the super admin switched it on for the shop: the permissions are closed otherwise)
Route::middleware(['auth', 'verified'])->prefix('telegram')->name('telegram.')->group(function () {
    Route::get('chats', \App\Livewire\TelegramChats::class)->middleware('can:telegram_chats.list')->name('chats');
    Route::get('bot', \App\Livewire\TelegramBotSettings::class)->middleware('can:telegram_bot.list')->name('bot');
    // Photos of a conversation, for staff only (kept out of the public folder)
    Route::get('photos/{message}', function (\App\Models\TelegramMessage $message) {
        abort_unless($message->photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($message->photo_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($message->photo_path, null, ['Cache-Control' => 'private, max-age=86400']);
    })->middleware('can:telegram_chats.list')->name('photo');
});


Route::get('items/{item}/photos', \App\Livewire\ItemPhotos::class)
    ->middleware(['auth', 'can:items.edit'])->name('items.photos');

Route::get('item-photos/{photo}', function (\App\Models\ItemPhoto $photo) {
    abort_unless(\App\Support\Tenancy::owns($photo) && \Illuminate\Support\Facades\Storage::disk('local')->exists($photo->path), 404);
    return \Illuminate\Support\Facades\Storage::disk('local')->response($photo->path, null, [
        'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
    ]);
})->middleware(['auth', 'can:items.list'])->name('items.photos.image');
