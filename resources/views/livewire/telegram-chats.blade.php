<div wire:poll.10s>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Telegram Chats') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-8">
            @unless ($bot->isConnected())
                <div class="mb-4 rounded-md bg-amber-50 p-3 text-sm text-amber-900 ring-1 ring-amber-200">
                    {{ __('The bot is not connected, so no new messages come in.') }}
                    @can('telegram_bot.list')
                        <a href="{{ route('telegram.bot') }}" wire:navigate class="font-semibold underline">{{ __('Connect it') }}</a>
                    @endcan
                </div>
            @endunless

            <div class="flex h-[calc(100vh-11rem)] min-h-[28rem] overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-gray-200">

                {{-- ============ Customers ============ --}}
                <aside class="{{ $selected ? 'hidden md:flex' : 'flex' }} w-full flex-col border-r border-gray-200 md:w-80">
                    <div class="border-b border-gray-200 p-3">
                        <input type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('Search customers…') }}"
                               class="block w-full rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                    </div>
                    <ul class="flex-1 divide-y divide-gray-100 overflow-y-auto">
                        @forelse ($customers as $c)
                            <li wire:key="cust-{{ $c->id }}">
                                <button type="button" wire:click="select({{ $c->id }})"
                                        class="flex w-full items-start gap-3 px-3 py-3 text-left hover:bg-gray-50 {{ $selected?->id === $c->id ? 'bg-indigo-50' : '' }}">
                                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_substr($c->name, 0, 1) }}</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="truncate text-sm {{ $c->unread_count ? 'font-bold text-gray-900' : 'font-semibold text-gray-800' }}">{{ $c->name }}</span>
                                            <span class="flex-none text-[11px] text-gray-400">{{ $c->last_message_at?->isToday() ? $c->last_message_at->format('H:i') : $c->last_message_at?->format('m-d') }}</span>
                                        </span>
                                        <span class="mt-0.5 flex items-center gap-1">
                                            <span class="flex-none text-xs" title="{{ $c->staffAnswers() ? __('Staff answers') : __('Bot answers') }}">{{ $c->staffAnswers() ? '👤' : '🤖' }}</span>
                                            <span class="truncate text-xs {{ $c->unread_count ? 'text-gray-900' : 'text-gray-500' }}">{{ $c->last_message_preview }}</span>
                                            @if ($c->unread_count)
                                                <span class="ml-auto flex-none rounded-full bg-red-600 px-1.5 text-[11px] font-bold text-white">{{ $c->unread_count }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </button>
                            </li>
                        @empty
                            <li class="p-6 text-center text-sm text-gray-500">{{ __('No chats yet. When customers write to your bot, they appear here.') }}</li>
                        @endforelse
                    </ul>
                </aside>

                {{-- ============ Conversation ============ --}}
                <section class="{{ $selected ? 'flex' : 'hidden md:flex' }} min-w-0 flex-1 flex-col">
                    @if ($selected)
                        <header class="flex flex-wrap items-center gap-2 border-b border-gray-200 px-3 py-2">
                            <button type="button" wire:click="back" class="md:hidden rounded p-1 text-gray-500 hover:bg-gray-100" aria-label="{{ __('Back') }}">&larr;</button>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-gray-900">{{ $selected->name }}</p>
                                <p class="truncate text-xs text-gray-500">
                                    @if ($selected->username) <a href="https://t.me/{{ $selected->username }}" target="_blank" rel="noopener" class="hover:underline">{{ '@' . $selected->username }}</a> · @endif
                                    @if ($selected->blocked_at) <span class="text-red-600">{{ __('Blocked the bot') }}</span> · @endif
                                    {{ $selected->staffAnswers() ? '👤 ' . __('Staff answers') : '🤖 ' . __('Bot answers') }}
                                </p>
                            </div>
                            @if ($canReply)
                                <button type="button" wire:click="toggleMode"
                                        class="rounded-md px-3 py-1.5 text-sm font-semibold shadow-sm {{ $selected->staffAnswers() ? 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-300 hover:bg-indigo-50' : 'bg-indigo-600 text-white hover:bg-indigo-500' }}">
                                    {{ $selected->staffAnswers() ? '🤖 ' . __('Let the bot answer') : '👤 ' . __('Staff answers') }}
                                </button>
                            @endif
                        </header>

                        <div class="flex-1 space-y-2 overflow-y-auto bg-gray-50 px-3 py-4"
                             x-data="{ atBottom: true }"
                             x-init="$el.scrollTop = $el.scrollHeight; Livewire.hook('commit', ({ succeed }) => succeed(() => $nextTick(() => { if (atBottom) $el.scrollTop = $el.scrollHeight })))"
                             x-on:scroll="atBottom = $el.scrollHeight - $el.scrollTop - $el.clientHeight < 80">
                            @if ($hasOlder)
                                <div class="text-center"><button type="button" wire:click="loadOlder" class="rounded-full bg-white px-3 py-1 text-xs text-gray-600 ring-1 ring-gray-200 hover:bg-gray-100">{{ __('Show older messages') }}</button></div>
                            @endif

                            @foreach ($messages as $m)
                                @if ($m->direction === 'sys')
                                    <div wire:key="msg-{{ $m->id }}" class="py-1 text-center text-[11px] text-gray-500">
                                        {{ $m->text === 'staff' ? '👤 ' . __(':name took over — the bot stays quiet for this customer', ['name' => $m->user?->name ?? '—']) : '🤖 ' . __(':name handed back to the bot', ['name' => $m->user?->name ?? '—']) }}
                                        · {{ $m->created_at->format('m-d H:i') }}
                                    </div>
                                    @continue
                                @endif
                                @php $out = $m->direction === 'out'; @endphp
                                <div wire:key="msg-{{ $m->id }}" class="flex {{ $out ? 'justify-end' : 'justify-start' }}">
                                    <div class="max-w-[85%] sm:max-w-[70%]">
                                        <div class="rounded-lg px-3 py-2 text-sm shadow-sm {{ ! $out ? 'bg-white text-gray-900 ring-1 ring-gray-200' : ($m->sender === 'staff' ? 'bg-indigo-600 text-white' : 'bg-indigo-50 text-gray-900 ring-1 ring-indigo-100') }}">
                                            @if ($m->type === 'photo')
                                                @if ($m->photo_path)
                                                    <a href="{{ route('telegram.photo', $m) }}" target="_blank" rel="noopener">
                                                        <img src="{{ route('telegram.photo', $m) }}" alt="" loading="lazy" class="mb-1 max-h-60 rounded-md">
                                                    </a>
                                                @else
                                                    <p class="italic opacity-70">📷 {{ __('Photo (deleted after 90 days)') }}</p>
                                                @endif
                                            @endif
                                            @if ($m->text)
                                                <p class="whitespace-pre-line break-words">{{ $m->text }}</p>
                                            @endif
                                            @if (! empty($m->meta['buttons']))
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @foreach ($m->meta['buttons'] as $b)
                                                        <span class="rounded border border-indigo-200 bg-white px-1.5 py-0.5 text-[11px] text-indigo-700">{{ $b }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 px-1 text-[11px] text-gray-400 {{ $out ? 'text-right' : '' }}">
                                            {{ $out ? ($m->sender === 'staff' ? '👤 ' . ($m->user?->name ?? __('Staff')) : '🤖 Bot') : '' }}
                                            {{ $m->created_at->isToday() ? $m->created_at->format('H:i') : $m->created_at->format('m-d H:i') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- ============ Staff reply ============ --}}
                        @if ($canReply)
                            <footer class="border-t border-gray-200 p-3">
                                @if ($selected->staffAnswers())
                                    <form wire:submit.prevent="send" class="space-y-2">
                                        @if ($photo)
                                            <div class="flex items-center gap-2">
                                                <img src="{{ $photo->temporaryUrl() }}" alt="" class="h-16 w-16 rounded-md object-cover ring-1 ring-gray-200">
                                                <button type="button" wire:click="$set('photo', null)" class="text-xs text-red-600 hover:underline">{{ __('Remove photo') }}</button>
                                            </div>
                                        @endif
                                        <div class="flex items-end gap-2">
                                            <label class="flex h-10 w-10 flex-none cursor-pointer items-center justify-center rounded-md bg-white text-lg ring-1 ring-inset ring-gray-300 hover:bg-gray-50" title="{{ __('Photo (camera or gallery)') }}">
                                                📷
                                                <input type="file" accept="image/*" wire:model="photo" class="sr-only">
                                            </label>
                                            <textarea rows="1" wire:model="reply" placeholder="{{ __('Write a message…') }}"
                                                      x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $el.form.requestSubmit() }"
                                                      class="block min-h-[2.5rem] flex-1 resize-y rounded-md border-0 py-2 text-sm text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600"></textarea>
                                            <button type="submit" wire:loading.attr="disabled" wire:target="send,photo"
                                                    class="h-10 rounded-md bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50">{{ __('Send') }}</button>
                                        </div>
                                        @error('reply') <span class="block text-sm text-red-600">{{ $message }}</span> @enderror
                                        @error('photo') <span class="block text-sm text-red-600">{{ $message }}</span> @enderror
                                    </form>
                                @else
                                    <p class="text-center text-sm text-gray-500">🤖 {{ __('The bot is answering this customer. Press "Staff answers" to write yourself.') }}</p>
                                @endif
                            </footer>
                        @endif
                    @else
                        <div class="flex flex-1 items-center justify-center p-6 text-center text-sm text-gray-500">{{ __('Choose a customer on the left.') }}</div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</div>
