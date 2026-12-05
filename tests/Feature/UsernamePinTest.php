<?php

use App\Livewire\Users\{UserCreate, UserEdit};
use App\Models\{Role, Tenant, User};
use Illuminate\Support\Facades\{Auth, Hash, RateLimiter};
use Livewire\Livewire;
use Livewire\Volt\Volt;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->create();
});

test('login uses a normalized username and PIN and preserves leading zeroes', function () {
    $this->admin->update(['username' => 'shop-admin', 'password' => Hash::make('001357')]);
    $this->get('/login')->assertOk()->assertSee('form.username', false)->assertSee('form.pin', false)
        ->assertDontSee('type="email"', false)->assertSee('inputmode="numeric"', false);
    Volt::test('pages.auth.login')->set('form.username', ' SHOP-ADMIN ')->set('form.pin', '001357')
        ->call('login')->assertHasNoErrors()->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($this->admin);
});

test('email and unconfigured legacy passwords cannot be used as PIN credentials', function () {
    Volt::test('pages.auth.login')->set('form.username', $this->admin->email)->set('form.pin', '135790')
        ->call('login')->assertHasErrors('form.username');
    $this->assertGuest();
    $this->admin->update(['pin_set_at' => null]);
    Volt::test('pages.auth.login')->set('form.username', $this->admin->username)->set('form.pin', '135790')
        ->call('login')->assertHasErrors('form.username');
    $this->assertGuest();
});

test('PIN login is throttled after five wrong attempts', function () {
    $key = strtolower($this->admin->username).'|127.0.0.1';
    RateLimiter::clear($key);
    for ($i = 0; $i < 5; $i++) {
        Volt::test('pages.auth.login')->set('form.username', $this->admin->username)->set('form.pin', '999999')
            ->call('login')->assertHasErrors('form.username');
    }
    Volt::test('pages.auth.login')->set('form.username', $this->admin->username)->set('form.pin', '135790')
        ->call('login')->assertHasErrors('form.username');
    $this->assertGuest();
    RateLimiter::clear($key);
});

test('an existing signed in account sets its first PIN from profile without changing its data', function () {
    $oldHash = $this->admin->password;
    $this->admin->update(['pin_set_at' => null]);
    $this->actingAs($this->admin);
    $this->get('/profile')->assertOk()->assertSee('Set your username and PIN here before signing out.')
        ->assertDontSee('type="email"', false);
    Volt::test('profile.update-password-form')->set('username', 'owner-login')->set('pin', '008866')->set('pin_confirmation', '008866')
        ->call('updatePin')->assertHasNoErrors()->assertDispatched('pin-updated');
    expect($this->admin->fresh()->username)->toBe('owner-login')->and($this->admin->fresh()->pin_set_at)->not->toBeNull()
        ->and(Hash::check('008866', $this->admin->fresh()->password))->toBeTrue()
        ->and($this->admin->fresh()->password)->not->toBe($oldHash)->not->toBe('008866');
});

test('existing PIN and matching confirmation are required after initial setup', function () {
    $remember = $this->admin->remember_token;
    $this->actingAs($this->admin);
    Volt::test('profile.update-password-form')->set('current_pin', '999999')->set('pin', '246802')->set('pin_confirmation', '246802')
        ->call('updatePin')->assertHasErrors('current_pin');
    Volt::test('profile.update-password-form')->set('current_pin', '135790')->set('pin', '246802')->set('pin_confirmation', '111111')
        ->call('updatePin')->assertHasErrors('pin');
    expect(Hash::check('135790', $this->admin->fresh()->password))->toBeTrue();
    Volt::test('profile.update-password-form')->set('current_pin', '135790')->set('pin', '246802')->set('pin_confirmation', '246802')
        ->call('updatePin')->assertHasNoErrors();
    expect($this->admin->fresh()->remember_token)->not->toBe($remember);
});

test('admins create username PIN accounts and reset only their own shop users', function () {
    $this->actingAs($this->admin);
    Livewire::test(UserCreate::class)->set('name', 'Cashier')->set('username', 'cashier-one')
        ->set('pin', '003579')->set('pin_confirmation', '003579')
        ->set('role_id', Role::firstOrCreate(['name' => 'staff'])->id)->call('save')->assertHasNoErrors();
    $cashier = User::where('username', 'cashier-one')->firstOrFail();
    expect($cashier->email)->toBeNull()->and($cashier->tenant_id)->toBe($this->admin->tenant_id)
        ->and(Hash::check('003579', $cashier->password))->toBeTrue()->and($cashier->pin_set_at)->not->toBeNull();
    Livewire::test(UserEdit::class, ['user' => $cashier])->set('pin', '008899')->set('pin_confirmation', '008899')
        ->call('save')->assertHasNoErrors();
    expect(Hash::check('008899', $cashier->fresh()->password))->toBeTrue();
    $other = User::factory()->create();
    $this->get(route('users.edit', $other))->assertNotFound();
});

test('usernames are unique across accounts and PIN must contain 6 to 12 digits', function () {
    $other = User::factory()->create(['username' => 'already-taken']);
    $this->actingAs($this->admin);
    $form = Livewire::test(UserCreate::class)->set('name', 'Cashier')->set('username', 'already-taken')
        ->set('pin', '123')->set('pin_confirmation', '123')->set('role_id', Role::firstOrCreate(['name' => 'staff'])->id);
    $form->call('save')->assertHasErrors(['username', 'pin']);
    $form->set('username', 'new-cashier')->set('pin', 'abcdef')->set('pin_confirmation', 'abcdef')->call('save')->assertHasErrors('pin');
    expect(User::where('username', 'new-cashier')->exists())->toBeFalse();
});

test('server recovery prompts for the PIN without putting it into arguments', function () {
    $this->artisan('app:set-user-pin', ['user' => $this->admin->id])
        ->expectsQuestion('Username', 'recovered-admin')->expectsQuestion('PIN (6-12 digits)', '004466')->expectsQuestion('Confirm PIN', '004466')
        ->assertSuccessful();
    expect($this->admin->fresh()->username)->toBe('recovered-admin')
        ->and(Hash::check('004466', $this->admin->fresh()->password))->toBeTrue();
});
