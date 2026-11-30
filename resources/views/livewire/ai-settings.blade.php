<div class="max-w-4xl mx-auto space-y-6">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ __('AI Settings') }}</h2>
    </x-slot>

    <div class="rounded-lg bg-white p-5 shadow-sm space-y-2">
        <h3 class="font-semibold text-gray-900">{{ __('Telegram text understanding') }}</h3>
        <p class="text-sm text-gray-600">{{ __('These keys are shared by shops you allow to use AI. Shop users cannot see or change the keys.') }}</p>
        <p class="text-sm text-gray-600">{{ __('The bot searches item names first, then tries Groq and Gemini. Prices and stock always come from the shop database.') }}</p>
        <p class="text-sm text-gray-600">{{ __('This enables text understanding. Photo search is not included yet.') }}</p>
    </div>

    <form wire:submit="save" class="space-y-6" autocomplete="off">
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <label class="flex items-start gap-3 text-sm font-medium text-gray-900">
                <input type="checkbox" wire:model="enabled" class="mt-1 rounded border-gray-300 text-indigo-600">
                <span>{{ __('Enable AI text understanding') }}
                    <span class="block font-normal text-gray-500 mt-1">{{ __('Also enable AI for the shop in Shop Accounts, then turn it on in the shop Telegram Bot page.') }}</span>
                </span>
            </label>
            @error('enabled') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @foreach ($providers as $provider => $label)
            <section class="rounded-lg bg-white p-5 shadow-sm space-y-4" wire:key="ai-provider-{{ $provider }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-semibold text-gray-900">{{ $label }}</h3>
                    <span class="text-sm {{ $configured[$provider] ? 'text-green-700' : 'text-gray-500' }}">{{ $configured[$provider] ? __('Key saved') : __('No key saved') }}</span>
                </div>
                <div>
                    <label for="{{ $provider }}-key" class="block text-sm font-medium text-gray-900">{{ __('API key') }}</label>
                    <input id="{{ $provider }}-key" type="password" wire:model="{{ $provider }}_api_key" autocomplete="new-password" spellcheck="false"
                        placeholder="{{ __('Paste a new key, or leave empty to keep the saved key') }}"
                        class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                    @error($provider . '_api_key') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="{{ $provider }}-model" class="block text-sm font-medium text-gray-900">{{ __('Model ID') }}</label>
                    <input id="{{ $provider }}-model" type="text" wire:model="{{ $provider }}_model" class="mt-1 block w-full rounded-md border-gray-300 text-sm" required>
                    @error($provider . '_model') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <a href="{{ $provider === 'groq' ? 'https://console.groq.com/keys' : 'https://aistudio.google.com/apikey' }}" target="_blank" rel="noopener noreferrer" class="inline-block text-sm text-indigo-700 underline">{{ __('Create or manage API keys') }}</a>
                <div class="flex flex-wrap gap-3">
                    <button type="button" wire:click="testConnection('{{ $provider }}')" wire:loading.attr="disabled" @disabled(! $configured[$provider])
                        class="rounded-md border border-indigo-300 px-4 py-2 text-sm font-semibold text-indigo-700 disabled:opacity-50">{{ __('Test saved connection') }}</button>
                    @if ($configured[$provider])
                        <button type="button" wire:click="removeKey('{{ $provider }}')" wire:confirm="{{ __('Remove this API key?') }}" wire:loading.attr="disabled"
                            class="rounded-md border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50">{{ __('Remove key') }}</button>
                    @endif
                </div>
            </section>
        @endforeach

        @error('connection') <p role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p> @enderror
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-600">{{ __('Save changes before testing. Saved keys are never displayed again.') }}</p>
            <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-indigo-600 px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">{{ __('Save AI settings') }}</button>
        </div>
        <p wire:loading wire:target="testConnection" role="status" class="text-sm text-gray-600">{{ __('Testing connection...') }}</p>
    </form>
</div>
