<?php

use App\Models\{Role, Tenant, User};
use Livewire\Volt\Volt;

beforeEach(function () { $this->withoutVite(); });

test('the public homepage is a Burmese operating guide with one POS entry', function () {
    $this->get('/')->assertOk()->assertSee('Eain Oo Nar')->assertSee('အသုံးပြုပုံ')
        ->assertSee('id="items-guide"', false)->assertSee('id="categories-guide"', false)->assertSee('id="invoices-guide"', false)
        ->assertSee('href="'.route('pos.open').'"', false)->assertSee('Dz')->assertSee('Pcs')
        ->assertDontSee('StockFlow')->assertDontSee('Powerful Features')->assertDontSee('href="/login"', false)
        ->assertDontSee('type="password"', false);
});

test('POS sends guests through login and then to their own home', function () {
    $user = User::factory()->create();
    $this->get(route('pos.open'))->assertRedirect(route('login'));
    $this->assertSame(route('pos.open'), session('url.intended'));
    Volt::test('pages.auth.login')->set('form.username', $user->username)->set('form.pin', '135790')
        ->call('login')->assertHasNoErrors()->assertRedirect(route('pos.open'));
    $this->get(route('pos.open'))->assertRedirect(route('dashboard'));
});

test('signed in staff enter invoices and can open the guide from the top bar', function () {
    $staff = User::factory()->create(['role_id' => Role::firstOrCreate(['name' => 'staff'])->id]);
    $this->actingAs($staff);
    $this->get(route('pos.open'))->assertRedirect(route('invoices.list'));
    $this->get('/invoices')->assertOk()->assertSee('aria-label="User Guide"', false)->assertSee('href="'.route('guide').'"', false);
    $this->get('/')->assertOk();
});

test('super admins can read the public guide and POS returns them to account management', function () {
    $super = User::factory()->create(['tenant_id' => null]);
    $super->forceFill(['is_super_admin' => true])->save();
    $this->actingAs($super);
    $this->get('/')->assertOk();
    $this->get(route('pos.open'))->assertRedirect(route('tenants.index'));
});

test('the guide is public even for suspended accounts but POS remains protected', function () {
    $user = User::factory()->create(['tenant_id' => Tenant::factory()->create(['status' => 'suspended'])->id]);
    $this->actingAs($user);
    $this->get('/')->assertOk();
    $this->get(route('pos.open'))->assertRedirect(route('login'));
    $this->assertGuest();
});
