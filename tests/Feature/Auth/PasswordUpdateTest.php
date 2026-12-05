<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;

test('password can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-password-form')
        ->set('current_pin', '135790')
        ->set('pin', '246802')
        ->set('pin_confirmation', '246802')
        ->call('updatePin');

    $component
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $this->assertTrue(Hash::check('246802', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-password-form')
        ->set('current_pin', '999999')
        ->set('pin', '246802')
        ->set('pin_confirmation', '246802')
        ->call('updatePin');

    $component
        ->assertHasErrors(['current_pin'])
        ->assertNoRedirect();
});
