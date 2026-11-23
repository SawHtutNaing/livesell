<?php

use App\Livewire\Credit\Receivables;
use App\Livewire\Dashboard;
use App\Livewire\InvoiceCreate;
use App\Livewire\InvoiceEdit;
use App\Livewire\InvoiceList;
use App\Livewire\InvoiceRefund;
use App\Livewire\Items;
use App\Livewire\Reports\ProfitLossReport;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\ItemLog;
use App\Models\Role;
use App\Models\Shop;
use App\Models\Tenant;
use App\Models\Township;
use App\Models\Unit;
use App\Models\User;
use App\Support\Profit;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Role::firstOrCreate(['name' => 'admin']);
    $this->user = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
    $this->actingAs($this->user);
});

test('profit report opens with zero figures for an empty shop', function () {
    Livewire::test(ProfitLossReport::class)->assertSee('Profit');
    $totals = Profit::summary(now()->startOfMonth(), now()->endOfMonth());
    expect($totals['cogs'])->toBe(0.0)->and($totals['net_profit'])->toBe(0.0);
});
