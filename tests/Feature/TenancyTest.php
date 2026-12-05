<?php

use App\Models\Owner;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;

beforeEach(function () {
    $this->withoutVite();

    $this->shopA = Tenant::factory()->create(['name' => 'Shop A']);
    $this->shopB = Tenant::factory()->create(['name' => 'Shop B']);

    $this->userA = User::factory()->create(['tenant_id' => $this->shopA->id]);
    $this->userB = User::factory()->create(['tenant_id' => $this->shopB->id]);

    Tenancy::runAs($this->shopA->id, fn () => Owner::create(['name' => 'Owner of A']));
    Tenancy::runAs($this->shopB->id, fn () => Owner::create(['name' => 'Owner of B']));
});

test('a user only sees their own shop data', function () {
    $this->actingAs($this->userA);

    expect(Owner::pluck('name')->all())->toBe(['Owner of A']);
});

test('records from another shop cannot be loaded by id', function () {
    $ownerOfB = Tenancy::runAs($this->shopB->id, fn () => Owner::first());

    $this->actingAs($this->userA);

    expect(Owner::find($ownerOfB->id))->toBeNull();
});

test('new records are stamped with the current shop', function () {
    $this->actingAs($this->userB);

    $owner = Owner::create(['name' => 'Second owner of B']);

    expect($owner->tenant_id)->toBe($this->shopB->id);
});

test('guests and console code are not scoped', function () {
    expect(Owner::count())->toBe(2);
});

test('a shop admin cannot open another shop user', function () {
    $this->actingAs($this->userA)
        ->get(route('users.edit', $this->userB))
        ->assertNotFound();
});

test('users of an expired shop are logged out', function () {
    $this->shopA->update(['expires_at' => now()->subDay()]);

    $this->actingAs($this->userA)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('users of a suspended shop are logged out', function () {
    $this->shopA->update(['status' => 'suspended']);

    $this->actingAs($this->userA)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('the super admin sees no shop data and is sent to shop accounts', function () {
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    $superAdmin->forceFill(['is_super_admin' => true])->save();

    $this->actingAs($superAdmin)
        ->get(route('dashboard'))
        ->assertRedirect(route('tenants.index'));

    $this->actingAs($superAdmin)
        ->get(route('tenants.index'))
        ->assertOk()
        ->assertSee('Shop A')
        ->assertSee('Shop B');

    expect(Owner::count())->toBe(0);
});

test('shop users cannot open shop accounts', function () {
    $this->actingAs($this->userA)
        ->get(route('tenants.index'))
        ->assertForbidden();
});

test('demo data fills only the chosen shop', function () {
    Role::firstOrCreate(['name' => 'admin']);

    \App\Support\DemoShopData::seed($this->shopA, $this->userA);

    $this->actingAs($this->userA);
    expect(\App\Models\Item::count())->toBe(24)
        ->and(\App\Models\Invoice::count())->toBeGreaterThan(150)
        ->and(\App\Models\Item::where('left_stock', '<', 0)->count())->toBe(0)
        ->and(\App\Models\ExpenseDetail::count())->toBeGreaterThan(20);

    $invoice = \App\Models\Invoice::with('items')->first();
    expect((float) $invoice->total_price)->toBe((float) $invoice->items->sum(fn ($i) => $i->quantity * $i->each_price))
        ->and($invoice->invoice_number)->toMatch('/^EON-\d{8}-\d{4,}$/');

    $this->actingAs($this->userB);
    expect(\App\Models\Item::count())->toBe(0)
        ->and(\App\Models\Invoice::count())->toBe(0);
});

test('super admin can create a shop with demo data', function () {
    Role::firstOrCreate(['name' => 'admin']);
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    $superAdmin->forceFill(['is_super_admin' => true])->save();

    \Livewire\Livewire::actingAs($superAdmin)
        ->test(\App\Livewire\Tenants::class)
        ->call('create')
        ->set('name', 'Demo Fashion')
        ->set('admin_name', 'Demo Admin')
        ->set('admin_username', 'demo-admin')
        ->set('admin_pin', '135790')
        ->call('save')
        ->assertHasNoErrors();

    $shop = Tenant::where('name', 'Demo Fashion')->firstOrFail();
    expect(Tenancy::runAs($shop->id, fn () => \App\Models\Item::count()))->toBe(24);
});

test('new shops get the default payment types, kept per shop', function () {
    Role::firstOrCreate(['name' => 'admin']);
    $superAdmin = User::factory()->create(['tenant_id' => null]);
    $superAdmin->forceFill(['is_super_admin' => true])->save();

    \Livewire\Livewire::actingAs($superAdmin)
        ->test(\App\Livewire\Tenants::class)
        ->call('create')
        ->set('name', 'Plain Shop')
        ->set('with_demo', false)
        ->set('admin_name', 'Plain Admin')
        ->set('admin_username', 'plain-admin')
        ->set('admin_pin', '135790')
        ->call('save')
        ->assertHasNoErrors();

    $shop = Tenant::where('name', 'Plain Shop')->firstOrFail();
    expect(Tenancy::runAs($shop->id, fn () => \App\Models\PaymentType::pluck('name')->all()))
        ->toBe(\App\Models\PaymentType::DEFAULTS);

    $this->actingAs($this->userA);
    expect(\App\Models\PaymentType::count())->toBe(0);
});

test('payment types can be managed and must be unique per shop', function () {
    Role::firstOrCreate(['name' => 'supervisor']);

    \Livewire\Livewire::actingAs($this->userA)
        ->test(\App\Livewire\PaymentTypes::class)
        ->set('name', 'KBZPay')->call('store')->assertHasNoErrors()
        ->set('name', 'KBZPay')->call('store')->assertHasErrors('name');

    $this->actingAs($this->userB);
    \Livewire\Livewire::test(\App\Livewire\PaymentTypes::class)
        ->set('name', 'KBZPay')->call('store')->assertHasNoErrors();

    expect(Tenancy::runAs($this->shopA->id, fn () => \App\Models\PaymentType::count()))->toBe(1);
});

test('demo invoices get a payment type', function () {
    Role::firstOrCreate(['name' => 'admin']);
    \App\Support\DemoShopData::seed($this->shopA, $this->userA);

    $this->actingAs($this->userA);
    expect(\App\Models\Invoice::whereNull('payment_type_id')->count())->toBe(0)
        ->and(\App\Models\Invoice::whereHas('paymentType', fn ($q) => $q->where('name', 'COD'))->whereNotNull('transition_id')->count())->toBe(0);
});

test('there is no whole-database download any more', function () {
    expect(\Illuminate\Support\Facades\Route::has('database.download'))->toBeFalse();
    $this->get('/database/download')->assertNotFound();
});

test('a fresh database has the three roles, and the super admin command works on it', function () {
    expect(\App\Models\Role::pluck('name')->sort()->values()->all())->toContain('admin', 'supervisor', 'staff');

    \App\Models\User::query()->delete();
    \App\Models\Role::query()->delete();   // even with no roles at all
    $this->artisan('app:make-super-admin', ['username' => 'boss'])
        ->expectsQuestion('PIN (6-12 digits)', '135790')->expectsQuestion('Confirm PIN', '135790')
        ->assertSuccessful();
    expect(\App\Models\User::where('username', 'boss')->value('is_super_admin'))->toBeTruthy();
});

test('the super admin command asks for the email when it is missing or not an email', function () {
    $this->artisan('app:make-super-admin', ['username' => 'INVALID NAME'])
        ->expectsOutputToContain('Username is invalid.')
        ->expectsQuestion('Username (used to log in)', 'owner')
        ->expectsQuestion('PIN (6-12 digits)', '135790')->expectsQuestion('Confirm PIN', '135790')
        ->assertSuccessful();
    expect(\App\Models\User::where('username', 'owner')->value('is_super_admin'))->toBeTruthy()
        ->and(\App\Models\User::where('username', 'INVALID NAME')->exists())->toBeFalse();

    $this->artisan('app:make-super-admin')
        ->expectsQuestion('Username (used to log in)', 'second')
        ->expectsQuestion('PIN (6-12 digits)', '135790')->expectsQuestion('Confirm PIN', '135790')
        ->assertSuccessful();
});
