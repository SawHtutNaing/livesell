<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Telegram Bot') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            {{-- ============ Status ============ --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-5" @if ($connected && ! $tested) wire:poll.5s @endif>
                @if ($connected)
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-xl">✅</span>
                            <div>
                                <p class="font-semibold text-gray-900">{{ __('Connected') }}: {{ $bot->bot_name }}
                                    <a href="https://t.me/{{ $bot->username }}" target="_blank" rel="noopener" class="text-indigo-700 underline">{{ '@' . $bot->username }}</a>
                                </p>
                                <p class="text-xs text-gray-500">{{ __('Since :date', ['date' => $bot->connected_at->format('Y-m-d H:i')]) }}</p>
                            </div>
                        </div>
                        @if ($canEdit)
                            <button type="button" wire:click="disconnect" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-red-600 ring-1 ring-inset ring-red-300 hover:bg-red-50">{{ __('Disconnect') }}</button>
                        @endif
                    </div>

                    {{-- Test: any message to the bot shows up here --}}
                    <div class="mt-4 rounded-md p-4 {{ $tested ? 'bg-green-50 ring-1 ring-green-200' : 'bg-amber-50 ring-1 ring-amber-200' }}">
                        @if ($tested)
                            <p class="text-sm font-semibold text-green-800">✅ {{ __('Message received from :name — the bot is working.', ['name' => $bot->last_from_name]) }}</p>
                            <p class="text-xs text-green-700">{{ $bot->last_update_at->diffForHumans() }}</p>
                        @else
                            <p class="text-sm font-semibold text-amber-900">{{ __('Test it: open your bot in Telegram on your phone and send it any message.') }}</p>
                            <p class="mt-1 text-xs text-amber-800">{{ __('This box turns green as soon as the message arrives (it checks every few seconds).') }}
                                <a href="https://t.me/{{ $bot->username }}" target="_blank" rel="noopener" class="font-semibold underline">t.me/{{ $bot->username }}</a></p>
                        @endif
                    </div>
                @else
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-xl">🤖</span>
                        <div>
                            <p class="font-semibold text-gray-900">{{ __('No bot connected yet') }}</p>
                            <p class="text-sm text-gray-500">{{ __('Follow the steps below. It takes about 2 minutes.') }}</p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- ============ How to make a bot ============ --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-5" x-data="{ open: {{ $connected ? 'false' : 'true' }} }">
                <button type="button" class="flex w-full items-center justify-between text-left" x-on:click="open = ! open">
                    <h3 class="font-semibold text-gray-900">{{ __('How to make your shop\'s bot') }}</h3>
                    <span class="text-gray-400" x-text="open ? '−' : '+'"></span>
                </button>
                <ol x-show="open" class="mt-4 space-y-4 text-sm text-gray-700">
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">1</span>
                        <div>{{ __('Open Telegram on your phone and search for') }} <a href="https://t.me/BotFather" target="_blank" rel="noopener" class="font-semibold text-indigo-700 underline">@BotFather</a> {{ __('(the official one has a blue tick). Press Start.') }}</div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">2</span>
                        <div>{{ __('Send') }} <code class="rounded bg-gray-100 px-1">/newbot</code></div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">3</span>
                        <div>{{ __('Send the bot\'s name, as customers will see it. For example: Vehicle POS Shop') }}</div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">4</span>
                        <div>{{ __('Send a username that ends with "bot", with no spaces. For example: vehicle_pos_shop_bot. If it is taken, try another.') }}</div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">5</span>
                        <div>{{ __('BotFather sends a token like') }} <code class="rounded bg-gray-100 px-1 text-xs">123456789:AAFk3...</code>. {{ __('Copy all of it and paste it below, then press Connect.') }}
                            <p class="mt-1 rounded bg-red-50 px-2 py-1 text-xs text-red-700">⚠️ {{ __('The token is the key to your bot. Do not share it or post it anywhere. If it leaks, send /revoke to BotFather and connect the new token here.') }}</p></div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">6</span>
                        <div>{{ __('Send your bot any message from your phone. The status above turns green when it works.') }}</div></li>
                    <li class="flex gap-3"><span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-gray-400 text-xs font-bold text-white">+</span>
                        <div class="text-gray-500">{{ __('Optional, in BotFather: /setuserpic for the shop logo, /setdescription for the text customers see before they press Start.') }}</div></li>
                </ol>
            </div>

            {{-- ============ Connect ============ --}}
            @if ($canEdit)
                <div class="bg-white shadow-sm sm:rounded-lg p-5">
                    <h3 class="font-semibold text-gray-900">{{ $connected ? __('Change the bot (new token)') : __('Connect your bot') }}</h3>
                    <form wire:submit.prevent="connect" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start">
                        <div class="flex-1">
                            <label for="bot-token" class="sr-only">{{ __('Bot token') }}</label>
                            <input id="bot-token" type="password" autocomplete="off" wire:model="token" placeholder="123456789:AAF..."
                                   class="block w-full rounded-md border-0 py-2 font-mono text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                            @error('token') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" wire:loading.attr="disabled" wire:target="connect"
                                class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">{{ __('Connect') }}</button>
                    </form>
                </div>
            @endif

            {{-- ============ What the bot shows customers ============ --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                <h3 class="font-semibold text-gray-900">{{ __('What the bot tells customers') }}</h3>
                <p class="mt-1 text-xs text-gray-500">{{ __('Prices and stock always come from your items. The cost price is never shown.') }}</p>

                <form wire:submit.prevent="saveSettings" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @if ($aiAllowed)
                        <div class="sm:col-span-2 rounded-md bg-indigo-50 p-4">
                            <label class="flex items-start gap-2 text-sm text-gray-900">
                                <input type="checkbox" wire:model="ai_enabled" @disabled(! $canEdit) class="mt-1 rounded border-gray-300 text-indigo-600">
                                <span>{{ __('Use AI to understand customer messages') }}
                                    <span class="block mt-1 text-xs text-gray-600">{{ __('When name search cannot answer, AI helps find the item. Prices and stock still come from your shop. Photo search is not included yet.') }}</span>
                                </span>
                            </label>
                        </div>
                    @endif
                    @error('ai_enabled') <p class="sm:col-span-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    <div>
                        <label for="price-level" class="block text-sm font-medium text-gray-900">{{ __('Price shown') }}</label>
                        <select id="price-level" wire:model="price_level" @disabled(! $canEdit) class="mt-1 block w-full rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                            @foreach ($levels as $level => $label)
                                <option value="{{ $level }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <span class="block text-sm font-medium text-gray-900">{{ __('Stock shown') }}</span>
                        <label class="mt-2 flex items-start gap-2 text-sm text-gray-700">
                            <input type="checkbox" wire:model="show_quantity" @disabled(! $canEdit) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600">
                            <span>{{ __('Also show how many are left') }} <span class="block text-xs text-gray-500">{{ __('Off: only "in stock" / "sold out".') }}</span></span>
                        </label>
                    </div>
                    <div>
                        <label for="contact-phone" class="block text-sm font-medium text-gray-900">{{ __('Phone for the "Contact" button') }}</label>
                        <input id="contact-phone" type="text" wire:model="contact_phone" @disabled(! $canEdit) placeholder="{{ $settings->phone_number ?? '09-...' }}" class="mt-1 block w-full rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                        <p class="mt-1 text-xs text-gray-500">{{ __('Empty: the phone number in Settings.') }}</p>
                    </div>
                    <div>
                        <label for="contact-text" class="block text-sm font-medium text-gray-900">{{ __('Extra contact text') }}</label>
                        <input id="contact-text" type="text" wire:model="contact_text" @disabled(! $canEdit) placeholder="{{ __('e.g. Open 9 am – 8 pm, Hlaing') }}" class="mt-1 block w-full rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="welcome-text" class="block text-sm font-medium text-gray-900">{{ __('Welcome message') }}</label>
                        <textarea id="welcome-text" rows="3" wire:model="welcome_text" @disabled(! $canEdit) placeholder="{{ __('Empty: a standard welcome with the shop name and an example.') }}" class="mt-1 block w-full rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300"></textarea>
                    </div>
                    @if ($canEdit)
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">{{ __('Save') }}</button>
                        </div>
                    @endif
                </form>
            </div>

            {{-- ============ Example reply ============ --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                <h3 class="font-semibold text-gray-900">{{ __('How the bot answers') }}</h3>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 text-sm">
                    <div class="rounded-lg bg-gray-50 p-3 ring-1 ring-gray-200">
                        <p class="text-xs text-gray-500">{{ __('Customer') }}</p>
                        <p class="mt-1 inline-block rounded-lg bg-white px-3 py-2 ring-1 ring-gray-200">polo ရှိလား</p>
                    </div>
                    <div class="rounded-lg bg-indigo-50 p-3 ring-1 ring-indigo-100">
                        <p class="text-xs text-indigo-700">🤖 Bot</p>
                        <p class="mt-1 whitespace-pre-line rounded-lg bg-white px-3 py-2 ring-1 ring-indigo-100">🛍 Polo Shirt
💰 13,000 ကျပ်

ဆိုဒ်များ —
S  ✅
M  ✅
XL  ❌ ကုန်နေပါတယ်</p>
                        <p class="mt-1 inline-block rounded border border-indigo-200 bg-white px-2 py-1 text-xs text-indigo-700">📞 ဆက်သွယ်ရန်</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
