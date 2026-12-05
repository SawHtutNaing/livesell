<?php

use App\Models\PaymentType;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $shop_name = '';
    public string $name = '';
    public string $username = '';
    public string $pin = '';
    public string $pin_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $this->username = strtolower(trim($this->username));
        $validated = $this->validate([
            'shop_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'username' => \App\Support\LoginIdentity::usernameRules(),
            'pin' => [...\App\Support\LoginIdentity::pinRules(), 'confirmed'],
        ]);

        // Every sign-up is a new shop account with a free trial; the person signing up is its admin.
        $user = DB::transaction(function () use ($validated) {
            $tenant = Tenant::create([
                'name' => $validated['shop_name'],
                'status' => 'active',
                'expires_at' => now()->addDays(Tenant::TRIAL_DAYS)->endOfDay(),
            ]);

            Tenancy::runAs($tenant->id, function () use ($tenant) {
                Setting::create([
                    'shop_name_title_one' => $tenant->name,
                ]);
                PaymentType::createDefaults();
            });

            return User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'password' => Hash::make($validated['pin']),
                'pin_set_at' => now(),
                'role_id' => Role::where('name', 'admin')->value('id'),
                'tenant_id' => $tenant->id,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <form wire:submit="register">
        <!-- Shop Name -->
        <div>
            <x-input-label for="shop_name" :value="__('Shop Name')" />
            <x-text-input wire:model="shop_name" id="shop_name" class="block mt-1 w-full" type="text" name="shop_name" required autofocus />
            <x-input-error :messages="$errors->get('shop_name')" class="mt-2" />
        </div>

        <!-- Name -->
        <div class="mt-4">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="username" :value="__('Username')" />
            <x-text-input wire:model="username" id="username" class="block mt-1 w-full" type="text" autocapitalize="none" name="username" required autocomplete="username" />
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="pin" :value="__('PIN')" />

            <x-text-input wire:model="pin" id="pin" class="block mt-1 w-full"
                            type="password" inputmode="numeric" minlength="6" maxlength="12"
                            name="pin"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('pin')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="pin_confirmation" :value="__('Confirm PIN')" />

            <x-text-input wire:model="pin_confirmation" id="pin_confirmation" class="block mt-1 w-full"
                            type="password" inputmode="numeric" minlength="6" maxlength="12"
                            name="pin_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('pin_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</div>
