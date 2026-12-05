<?php
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public function mount(): void { $this->name = Auth::user()->name; }
    public function updateProfileInformation(): void
    {
        $data = $this->validate(['name' => ['required', 'string', 'max:255']]);
        Auth::user()->update($data);
        $this->dispatch('profile-updated', name: Auth::user()->name);
    }
}; ?>
<section>
    <h2 class="text-lg font-semibold text-gray-900">{{ __('Profile Information') }}</h2>
    <form wire:submit="updateProfileInformation" class="mt-6 space-y-5">
        <div><x-input-label for="profile-name" :value="__('Name')" /><x-text-input id="profile-name" wire:model="name" class="mt-2 block w-full" type="text" autocomplete="name" required /><x-input-error :messages="$errors->get('name')" class="mt-2" /></div>
        <div class="flex flex-wrap items-center gap-4"><x-primary-button>{{ __('Save') }}</x-primary-button><x-action-message on="profile-updated">{{ __('Saved.') }}</x-action-message></div>
    </form>
</section>
