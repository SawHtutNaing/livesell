<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $user = auth()->user();
        $home = $user->isSuperAdmin() ? 'tenants.index' : \App\Support\Permissions::homeRoute($user);
        $this->redirectIntended(default: route($home ?? 'guide', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="font-display text-2xl font-bold text-gray-900">{{ __('Log in') }}</h1>
    <p class="mb-6 mt-2 text-sm text-gray-500">{{ __('Sign in to manage your shop.') }}</p>
    <p class="mb-5 text-sm text-gray-500">{{ __('Use your username and 6–12 digit PIN.') }}</p>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login">
        <!-- Email Address -->
        <div>
            <x-input-label for="username" :value="__('Username')" />
            <x-text-input wire:model="form.username" id="username" class="block mt-1 w-full" type="text" autocapitalize="none" spellcheck="false" name="username" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.username')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="pin" :value="__('PIN')" />

            <x-text-input wire:model="form.pin" id="pin" class="block mt-1 w-full"
                            type="password" inputmode="numeric" pattern="[0-9]{6,12}" minlength="6" maxlength="12"
                            name="pin"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('form.pin')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-brand-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="mt-6">


            <x-primary-button class="w-full">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>
    <p class="mt-5 text-sm leading-relaxed text-gray-500">{{ __('Forgot your PIN? Ask your shop admin to reset it.') }}</p>
    <a href="{{ route('guide') }}" class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-brand-700">{{ __('User Guide') }}</a>
</div>
