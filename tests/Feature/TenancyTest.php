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
