<?php

use App\Livewire\RolePermissions;
use App\Livewire\Settings;
use App\Livewire\Units;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Permissions;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    foreach (['admin', 'supervisor', 'staff'] as $name) {
        Role::firstOrCreate(['name' => $name]);
    }

    $this->tenant = Tenant::factory()->create();
    $make = fn (string $role) => User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role_id' => Role::where('name', $role)->value('id'),
    ]);
    $this->admin = $make('admin');
    $this->supervisor = $make('supervisor');
    $this->staff = $make('staff');
});

test('defaults keep the old access: staff sell, supervisor manages stock', function () {
    $this->actingAs($this->staff);
    expect(Permissions::allows($this->staff, 'invoices.create'))->toBeTrue()
        ->and(Permissions::allows($this->staff, 'units.list'))->toBeFalse();
    $this->get(route('invoices.list'))->assertOk();
    $this->get(route('units'))->assertForbidden();

    $this->actingAs($this->supervisor);
    $this->get(route('units'))->assertOk();
    $this->get(route('invoices.list'))->assertForbidden();
    $this->get(route('reports.inventory'))->assertForbidden();

    $this->actingAs($this->admin);
    $this->get(route('reports.inventory'))->assertOk();
    $this->get(route('permissions.index'))->assertOk();
});

test('admin can give a role list only, and the role then cannot create, edit or delete', function () {
    $this->actingAs($this->admin);
    Livewire::test(RolePermissions::class)
        ->set('grid.staff.units.list', true)
        ->call('save');

    $this->actingAs($this->staff);
    $this->get(route('units'))->assertOk()->assertDontSee('Create Unit');

    $unit = Unit::create(['name' => 'ထည်', 'count' => 1]);
    Livewire::test(Units::class)->call('delete', $unit->id)->assertForbidden();
    Livewire::test(Units::class)->set('name', 'ဒါဇင်')->set('count', 12)->call('save')->assertForbidden();
    expect(Unit::count())->toBe(1);
});

test('turning on edit also opens the page, and turning off list closes everything', function () {
    $this->actingAs($this->admin);
    Livewire::test(RolePermissions::class)
        ->set('grid.supervisor.categories.edit', true)
        ->assertSet('grid.supervisor.categories.list', true)
        ->set('grid.supervisor.units.list', false)
        ->assertSet('grid.supervisor.units.edit', false)
        ->call('save');

    expect(Permissions::allows($this->supervisor, 'categories.edit'))->toBeTrue()
        ->and(Permissions::allows($this->supervisor, 'categories.create'))->toBeFalse()
        ->and(Permissions::allows($this->supervisor, 'units.list'))->toBeFalse();
});

test('only admins manage permissions', function () {
    $this->actingAs($this->supervisor);
    $this->get(route('permissions.index'))->assertForbidden();
});

test('a user without dashboard access is sent to a page they can open', function () {
    $this->actingAs($this->admin);
    Livewire::test(RolePermissions::class)->set('grid.staff.dashboard.list', false)->call('save');

    $this->actingAs($this->staff);
    Livewire::test(\App\Livewire\Dashboard::class)->assertRedirect(route('invoices.list'));
});

test('receipt lines can be shown or hidden in settings', function () {
    $this->actingAs($this->admin);
    Livewire::test(Settings::class)
        ->set('this_month_target', 100)
        ->set('receipt_fields.seller', true)
        ->set('receipt_fields.customer_phone', false)
        ->set('logo_print_mode', 'line')
        ->call('save')
        ->assertHasNoErrors();

    $fields = Setting::first()->receiptFields();
    expect($fields['seller'])->toBeTrue()
        ->and($fields['customer_phone'])->toBeFalse()
        ->and($fields['customer'])->toBeTrue()
        ->and(Setting::first()->logo_print_mode)->toBe('line');
});
