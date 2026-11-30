<div class="max-w-4xl mx-auto space-y-6">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">{{ __('AI Settings') }}</h2>
    </x-slot>

    <div class="rounded-lg bg-white p-5 shadow-sm space-y-2">
        <h3 class="font-semibold text-gray-900">{{ __('Telegram text understanding') }}</h3>
        <p class="text-sm text-gray-600">{{ __('These keys are shared by shops you allow to use AI. Shop users cannot see or change the keys.') }}</p>
        <p class="text-sm text-gray-600">{{ __('The bot searches item names first, then tries Groq and Gemini. Prices and stock always come from the shop database.') }}</p>
        <p class="text-sm text-gray-600">{{ __('Configure text understanding here and Lambda photo search below.') }}</p>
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

    <form wire:submit="saveVision" autocomplete="off" class="cc-card space-y-5 p-5">
        <div>
            <h3 class="cc-section-title">{{ __('Lambda photo search') }}</h3>
            <p class="mt-2 text-sm text-gray-500">{{ __('Reference photos and Telegram photos use this shared service. Prices and stock stay in the shop database.') }}</p>
        </div>
        <label class="flex items-center gap-3 text-sm font-medium">
            <input type="checkbox" wire:model="vision_enabled" class="rounded border-gray-300 text-green-500">
            {{ __('Enable photo search') }}
        </label>
        @error('vision_enabled') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        <div>
            <label for="vision-url" class="block text-sm font-medium">{{ __('Lambda Function URL') }}</label>
            <input id="vision-url" type="url" wire:model="vision_url" placeholder="https://your-id.lambda-url.ap-southeast-1.on.aws/" class="mt-1 block w-full">
            @error('vision_url') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="vision-token" class="block text-sm font-medium">VISION_TOKEN</label>
                <span class="text-xs text-gray-500">{{ $configured['vision_token'] ? __('Token saved') : __('No token saved') }}</span>
            </div>
            <input id="vision-token" type="password" wire:model="vision_token" autocomplete="new-password" spellcheck="false"
                placeholder="{{ __('Paste a new token, or leave empty to keep the saved token') }}" class="mt-1 block w-full">
            @error('vision_token') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="vision-model" class="block text-sm font-medium">{{ __('Image model ID') }}</label>
            <input id="vision-model" wire:model="vision_model" class="mt-1 block w-full">
            <p class="mt-1 text-xs text-gray-500">{{ __('Changing the model requires reindexing all reference photos. Different model vectors are never compared.') }}</p>
            @error('vision_model') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <details class="rounded-lg border border-gray-200 p-4">
            <summary class="cursor-pointer text-sm font-medium">{{ __('Matching thresholds') }}</summary>
            <p class="mt-3 text-xs text-gray-500">{{ __('These are starting values. Test real photos and unrelated items before relying on automatic matches. Similarity is not a probability.') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <label class="text-sm">{{ __('Direct match threshold') }}<input type="number" step="0.001" min="0.5" max="0.999" wire:model="vision_match_threshold" class="mt-1 block w-full"></label>
                <label class="text-sm">{{ __('Candidate threshold') }}<input type="number" step="0.001" min="0.5" max="0.999" wire:model="vision_candidate_threshold" class="mt-1 block w-full"></label>
                <label class="text-sm">{{ __('Minimum match margin') }}<input type="number" step="0.001" min="0" max="0.5" wire:model="vision_match_margin" class="mt-1 block w-full"></label>
            </div>
        </details>
        @foreach (['vision_match_threshold', 'vision_candidate_threshold', 'vision_match_margin'] as $field)
            @error($field) <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        @endforeach
        @error('vision_connection') <p role="alert" class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
        <div class="cc-toolbar">
            <button type="submit" wire:loading.attr="disabled" class="cc-button cc-button-primary">{{ __('Save photo search settings') }}</button>
            <button type="button" wire:click="testVisionConnection" wire:loading.attr="disabled" @disabled(! $configured['vision']) class="cc-button cc-button-secondary">{{ __('Test saved connection') }}</button>
            @if ($configured['vision_token'])
                <button type="button" wire:click="removeVisionToken" wire:confirm="{{ __('Remove the Lambda token and disable photo search?') }}" class="cc-button border border-red-200 text-red-600">{{ __('Remove token') }}</button>
            @endif
        </div>
        <p class="text-xs text-gray-500">{{ __('Save before testing. The saved token is encrypted and never displayed again.') }}</p>
        <p wire:loading wire:target="testVisionConnection" role="status" class="text-sm text-gray-500">{{ __('Testing connection...') }}</p>
    </form>
</div>
