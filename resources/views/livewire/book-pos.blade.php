<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Sell') }}</h2>
    </x-slot>

    <div class="py-6"
         x-data="{
            printReceipt(url) {
                const old = document.getElementById('receipt-frame');
                if (old) old.remove();
                const f = document.createElement('iframe');
                f.id = 'receipt-frame';
                f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
                f.src = url;
                document.body.appendChild(f);
            }
         }"
         x-on:sale-done.window="printReceipt($event.detail.url)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-5 gap-6">

            {{-- ============ Find books ============ --}}
            <section class="lg:col-span-3 space-y-4">
                <div class="bg-white shadow-sm rounded p-4">
                    <label for="pos-search" class="text-sm font-bold text-gray-800">{{ __('Scan ISBN / barcode, or type a title or author') }}</label>
                    <div class="relative mt-2">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6v12M7 6v12M10 6v12M14 6v12M17 6v12M20 6v12"/></svg>
                        <input id="pos-search" type="text" autocomplete="off" autofocus
                               wire:model.live.debounce.250ms="search" wire:keydown.enter.prevent="scanOrSearch"
                               x-on:scanned.window="$el.focus()"
                               class="block w-full rounded border-0 py-3 pl-11 text-base shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600"
                               placeholder="{{ __('e.g. 978… or Minna no Nihongo') }}">
                    </div>
                    @error('search') <span class="mt-1 block text-sm text-red-600">{{ $message }}</span> @enderror
                </div>

                @if ($results)
                    <ul class="bg-white shadow-sm rounded divide-y divide-gray-100">
                        @foreach ($results as $r)
                            <li wire:key="res-{{ $r['id'] }}">
                                <button type="button" wire:click="add({{ $r['id'] }})" @disabled($r['stock'] < 1)
                                        class="flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-indigo-50 disabled:opacity-50 disabled:hover:bg-white">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-bold text-gray-900">{{ $r['title'] }}</span>
                                        <span class="block truncate text-sm text-gray-600">{{ $r['author'] }}@if ($r['shelf']) · {{ __('Shelf :s', ['s' => $r['shelf']]) }}@endif</span>
                                    </span>
                                    @if ($r['level'])<span class="rounded bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-800">{{ $r['level'] }}</span>@endif
                                    <span class="w-16 text-right text-xs {{ $r['stock'] > 0 ? 'text-gray-500' : 'text-red-600' }}">{{ $r['stock'] > 0 ? __(':n left', ['n' => $r['stock']]) : __('Out of stock') }}</span>
                                    <span class="w-24 text-right font-bold text-indigo-700">{{ number_format($r['price']) }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @elseif (mb_strlen(trim($search)) >= 2)
                    <p class="rounded bg-white p-6 text-center text-gray-500 shadow-sm">{{ __('No books found. Try another word.') }}</p>
                @endif

                @if ($lastInvoiceId)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded bg-green-50 p-4 ring-1 ring-green-200">
                        <p class="font-bold text-green-900">{{ __('Sale :number saved.', ['number' => $lastInvoiceNumber]) }}</p>
                        <button type="button" x-on:click="printReceipt(@js(route('pos.receipt', $lastInvoiceId)))"
                                class="rounded bg-green-600 px-4 py-2 text-sm font-bold text-white">{{ __('Print receipt') }}</button>
                    </div>
                @endif
            </section>

            {{-- ============ Cart ============ --}}
            <section class="lg:col-span-2">
                <div class="bg-white shadow-sm rounded">
                    <div class="flex items-center justify-between border-b px-4 py-3">
                        <h3 class="font-bold text-gray-900">{{ __('Cart') }} <span class="text-gray-500">({{ collect($cart)->sum('quantity') }})</span></h3>
                        @if ($cart)
                            <button type="button" wire:click="clearCart" class="text-sm text-gray-500 hover:text-red-600">{{ __('Clear') }}</button>
                        @endif
                    </div>

                    <ul class="divide-y divide-gray-100">
                        @forelse ($cart as $i => $line)
                            <li wire:key="cart-{{ $line['item_id'] }}" class="px-4 py-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-gray-900">{{ $line['title'] }}</p>
                                        <p class="truncate text-xs text-gray-500">{{ $line['author'] }}</p>
                                    </div>
                                    <p class="whitespace-nowrap font-bold text-gray-900">{{ number_format($line['quantity'] * $line['price']) }}</p>
                                </div>
                                <div class="mt-2 flex items-center gap-2">
                                    <button type="button" wire:click="decrease({{ $i }})" class="h-8 w-8 rounded-full ring-1 ring-gray-300 hover:bg-gray-100" aria-label="−">−</button>
                                    <input type="number" min="1" max="{{ $line['stock'] }}" wire:model.blur="cart.{{ $i }}.quantity" class="w-14 rounded border-0 py-1 text-center text-sm ring-1 ring-inset ring-gray-300">
                                    <button type="button" wire:click="increase({{ $i }})" class="h-8 w-8 rounded-full ring-1 ring-gray-300 hover:bg-gray-100" aria-label="+">+</button>
                                    <span class="text-xs text-gray-500">×</span>
                                    <input type="number" min="0" wire:model.blur="cart.{{ $i }}.price" class="w-24 rounded border-0 py-1 text-right text-sm ring-1 ring-inset ring-gray-300">
                                    <button type="button" wire:click="remove({{ $i }})" class="ml-auto text-xs text-red-600">{{ __('Remove') }}</button>
                                </div>
                                @error("cart.$i.quantity") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                            </li>
                        @empty
                            <li class="px-4 py-10 text-center text-sm text-gray-500">{{ __('Scan or search to add books.') }}</li>
                        @endforelse
                    </ul>

                    <div class="space-y-3 border-t px-4 py-4 text-sm">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" wire:model.blur="customer_name" placeholder="{{ __('Customer name (optional)') }}" class="rounded border-0 py-1.5 text-sm ring-1 ring-inset ring-gray-300">
                            <input type="tel" wire:model.blur="customer_phone" placeholder="{{ __('Phone (optional)') }}" class="rounded border-0 py-1.5 text-sm ring-1 ring-inset ring-gray-300">
                        </div>
                        @error('customer_phone') <span class="block text-xs text-red-600">{{ $message }}</span> @enderror

                        <div class="flex justify-between"><span class="text-gray-600">{{ __('Subtotal') }}</span><span class="font-bold">{{ number_format($subtotal) }}</span></div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">{{ __('Discount') }}</span>
                            <input type="number" min="0" wire:model.live.debounce.400ms="discount" class="w-28 rounded border-0 py-1 text-right text-sm ring-1 ring-inset ring-gray-300">
                        </div>
                        @error('discount') <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        <div class="flex items-baseline justify-between border-t pt-3">
                            <span class="text-base font-bold">{{ __('Total') }}</span>
                            <span class="text-2xl font-bold text-indigo-700">{{ number_format($total) }} <span class="text-sm">{{ $currency }}</span></span>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model="payment_type_id" class="rounded border-0 py-1.5 text-sm ring-1 ring-inset ring-gray-300">
                                @foreach ($paymentTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" min="0" wire:model.live.debounce.400ms="received" placeholder="{{ __('Cash received') }}" class="rounded border-0 py-1.5 text-right text-sm ring-1 ring-inset ring-gray-300">
                        </div>
                        @if ($received !== null && $received !== '' && (float) $received >= $total && $total > 0)
                            <div class="flex justify-between rounded bg-indigo-50 px-3 py-2"><span class="font-bold text-indigo-900">{{ __('Change') }}</span><span class="text-lg font-bold text-indigo-800">{{ number_format((float) $received - $total) }}</span></div>
                        @endif

                        <details class="text-xs text-gray-600">
                            <summary class="cursor-pointer">{{ __('Paid less (credit)?') }}</summary>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <span>{{ __('Paid now') }}</span>
                                <input type="number" min="0" wire:model.blur="paid" placeholder="{{ number_format($total) }}" class="w-28 rounded border-0 py-1 text-right text-sm ring-1 ring-inset ring-gray-300">
                            </div>
                            @error('paid') <span class="block text-xs text-red-600">{{ $message }}</span> @enderror
                        </details>

                        <button type="button" wire:click="checkout" wire:loading.attr="disabled" @disabled(! $cart)
                                class="w-full rounded bg-indigo-600 py-3 text-base font-bold text-white disabled:opacity-50">
                            {{ __('Pay & print receipt') }}
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
