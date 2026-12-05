<?php
use App\Support\LoginIdentity;
use Illuminate\Support\Facades\{Auth, Hash};
use Illuminate\Support\Str;
use Livewire\Volt\Component;

new class extends Component
{
    public string $username = '';
    public string $current_pin = '';
    public string $pin = '';
    public string $pin_confirmation = '';
    public function mount(): void { $this->username = Auth::user()->username; }
    public function updatePin(): void
    {
        $user = Auth::user();
        $this->username = strtolower(trim($this->username));
        $rules = ['username' => LoginIdentity::usernameRules($user->id), 'pin' => [...LoginIdentity::pinRules(), 'confirmed']];
        if ($user->pin_set_at !== null) { $rules['current_pin'] = ['required', 'string', 'current_password']; }
        $this->validate($rules);
        $user->forceFill(['username' => $this->username, 'password' => Hash::make($this->pin), 'pin_set_at' => now(), 'remember_token' => Str::random(60)])->save();
        $this->reset('current_pin', 'pin', 'pin_confirmation');
        \Illuminate\Support\Facades\Session::regenerate();
        $this->dispatch('pin-updated');
    }
}; ?>
<section>
    <h2 class="text-lg font-semibold text-gray-900">{{ __('Username and PIN') }}</h2>
    <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ __('Use a unique username and a 6–12 digit PIN to sign in.') }}</p>
    @if (! auth()->user()->pin_set_at)
        <p class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900">{{ __('Set your username and PIN here before signing out. Existing accounts need this one-time setup.') }}</p>
    @endif
    <form wire:submit="updatePin" class="mt-6 space-y-5">
        <div><x-input-label for="profile-username" :value="__('Username')" /><x-text-input id="profile-username" wire:model="username" class="mt-2 block w-full" type="text" autocapitalize="none" spellcheck="false" autocomplete="username" required /><p class="mt-1 text-xs text-gray-500">{{ __('3–50 characters: lowercase letters, numbers, dots, underscores or hyphens.') }}</p><x-input-error :messages="$errors->get('username')" class="mt-2" /></div>
        @if (auth()->user()->pin_set_at)
            <div><x-input-label for="current-pin" :value="__('Current PIN')" /><x-text-input id="current-pin" wire:model="current_pin" class="mt-2 block w-full" type="password" inputmode="numeric" minlength="6" maxlength="12" autocomplete="current-password" required /><x-input-error :messages="$errors->get('current_pin')" class="mt-2" /></div>
        @endif
        <div><x-input-label for="new-pin" :value="__('New PIN')" /><x-text-input id="new-pin" wire:model="pin" class="mt-2 block w-full" type="password" inputmode="numeric" pattern="[0-9]{6,12}" minlength="6" maxlength="12" autocomplete="new-password" required /><x-input-error :messages="$errors->get('pin')" class="mt-2" /></div>
        <div><x-input-label for="confirm-pin" :value="__('Confirm PIN')" /><x-text-input id="confirm-pin" wire:model="pin_confirmation" class="mt-2 block w-full" type="password" inputmode="numeric" minlength="6" maxlength="12" autocomplete="new-password" required /></div>
        <div class="flex flex-wrap items-center gap-4"><x-primary-button wire:loading.attr="disabled">{{ __('Save username and PIN') }}</x-primary-button><x-action-message on="pin-updated">{{ __('Saved.') }}</x-action-message></div>
    </form>
</section>
