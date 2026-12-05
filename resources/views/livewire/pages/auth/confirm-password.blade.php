<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $pin = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'pin' => \App\Support\LoginIdentity::pinRules(),
        ]);

        if (Auth::user()->pin_set_at === null || ! Auth::guard('web')->validate([
            'username' => Auth::user()->username,
            'password' => $this->pin,
        ])) {
            throw ValidationException::withMessages([
                'pin' => __('Username or PIN is incorrect.'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-4 text-sm text-gray-600">
        {{ __('This is a secure area of the application. Please confirm your PIN before continuing.') }}
    </div>

    <form wire:submit="confirmPassword">
        <!-- Password -->
        <div>
            <x-input-label for="pin" :value="__('PIN')" />

            <x-text-input wire:model="pin"
                          id="pin"
                          class="block mt-1 w-full"
                          type="password" inputmode="numeric" minlength="6" maxlength="12"
                          name="pin"
                          required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-4">
            <x-primary-button>
                {{ __('Confirm') }}
            </x-primary-button>
        </div>
    </form>
</div>
