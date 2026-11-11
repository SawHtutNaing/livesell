<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Books') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-600">{{ __(':books titles · :copies copies in stock', ['books' => number_format($totalBooks), 'copies' => number_format($totalCopies)]) }}</p>
                <div class="flex flex-wrap gap-2">
                    @can('labels.list')
                        <a href="{{ route('labels.index') }}" wire:navigate class="rounded bg-white px-3 py-2 text-sm text-gray-800 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Print barcode stickers') }}</a>
                    @endcan
                    @can('items.create')
                        <button type="button" wire:click="create" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white">+ {{ __('Add book') }}</button>
                    @endcan
                </div>
            </div>

            {{-- Filters --}}
            <div class="grid grid-cols-1 gap-3 rounded bg-white p-4 shadow-sm sm:grid-cols-4">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Title, author, publisher or ISBN') }}" class="sm:col-span-2 rounded border-0 py-2 ring-1 ring-inset ring-gray-300">
                <select wire:model.live="language" class="rounded border-0 py-2 ring-1 ring-inset ring-gray-300">
                    <option value="">{{ __('All languages') }}</option>
                    @foreach ($languages as $l)<option value="{{ $l }}">{{ __($l) }}</option>@endforeach
                </select>
                <select wire:model.live="categoryId" class="rounded border-0 py-2 ring-1 ring-inset ring-gray-300">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}">{{ __($c->name) }}</option>@endforeach
                </select>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 sm:col-span-4">
                    <input type="checkbox" wire:model.live="lowOnly" class="rounded border-gray-300 text-red-600"> {{ __('Only books running low') }}
                </label>
            </div>

            {{-- List --}}
            <div class="overflow-x-auto rounded bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('Title') }}</th>
                            <th class="px-3 py-3 text-left">{{ __('Category') }}</th>
                            <th class="px-3 py-3 text-left">{{ __('Level') }}</th>
                            <th class="px-3 py-3 text-left">{{ __('ISBN / Barcode') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Price') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('Stock') }}</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($books as $book)
                            <tr wire:key="book-{{ $book->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-bold text-gray-900">{{ $book->name }}</p>
                                    <p class="text-xs text-gray-500">{{ collect([$book->author, $book->publisher, $book->published_year])->filter()->implode(' · ') }}</p>
                                </td>
                                <td class="px-3 py-3 text-gray-700">{{ $book->category ? __($book->category->name) : '—' }}<span class="block text-xs text-gray-500">{{ __($book->language ?? '') }}</span></td>
                                <td class="px-3 py-3">@if ($book->level)<span class="rounded bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-800">{{ $book->level }}</span>@endif</td>
                                <td class="px-3 py-3 font-mono text-xs text-gray-600">{{ $book->barcode }}<span class="block text-gray-400">{{ $book->code }}@if ($book->shelf) · {{ __('Shelf :s', ['s' => $book->shelf]) }}@endif</span></td>
                                <td class="px-3 py-3 text-right font-bold text-gray-900">{{ number_format($prices[$book->id] ?? 0) }}</td>
                                <td class="px-3 py-3 text-right">
                                    <span class="font-bold {{ $book->left_stock < 1 ? 'text-red-600' : ($book->low_stock_alert !== null && $book->left_stock <= $book->low_stock_alert ? 'text-amber-700' : 'text-gray-900') }}">{{ number_format($book->left_stock) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                    <a href="{{ route('items.logs', $book) }}" wire:navigate class="text-gray-600 hover:text-gray-900">{{ __('Stock log') }}</a>
                                    @can('labels.list')<a href="{{ route('labels.index', ['items' => $book->id]) }}" wire:navigate class="ml-3 text-gray-600 hover:text-gray-900">{{ __('Sticker') }}</a>@endcan
                                    @can('items.edit')<button type="button" wire:click="edit({{ $book->id }})" class="ml-3 text-indigo-700">{{ __('Edit') }}</button>@endcan
                                    @can('items.delete')<button type="button" wire:click="delete({{ $book->id }})" class="ml-3 text-red-600">{{ __('Delete') }}</button>@endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">{{ __('No books found. Try another word.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $books->links() }}</div>
        </div>
    </div>

    {{-- ============ Add / edit book ============ --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-black/40" wire:click="closeForm"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <form wire:submit.prevent="save" class="relative w-full max-w-2xl rounded bg-white shadow-xl">
                    <div class="border-b px-6 py-4">
                        <h3 class="text-lg font-bold text-gray-900">{{ $editingId ? __('Edit book') : __('Add book') }}</h3>
                    </div>
                    <div class="grid grid-cols-1 gap-4 px-6 py-5 sm:grid-cols-6">
                        @php $in = 'mt-1 block w-full rounded border-0 py-2 ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600'; $lb = 'block text-sm font-bold text-gray-700'; $er = 'mt-1 block text-xs text-red-600'; @endphp
                        <div class="sm:col-span-6">
                            <label class="{{ $lb }}">{{ __('Title') }} *</label>
                            <input type="text" wire:model="title" class="{{ $in }}" autofocus>
                            @error('title') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="{{ $lb }}">{{ __('Author') }}</label>
                            <input type="text" wire:model="author" class="{{ $in }}">
                            @error('author') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="{{ $lb }}">{{ __('Publisher') }}</label>
                            <input type="text" wire:model="publisher" class="{{ $in }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Language') }}</label>
                            <select wire:model="form_language" class="{{ $in }}">
                                @foreach ($languages as $l)<option value="{{ $l }}">{{ __($l) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Level') }} <span class="font-normal text-gray-500">(JLPT / CEFR)</span></label>
                            <select wire:model="level" class="{{ $in }}">
                                <option value="">—</option>
                                @foreach ($levels as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach
                            </select>
                            @error('level') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Year') }}</label>
                            <input type="number" wire:model="published_year" class="{{ $in }}">
                            @error('published_year') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="{{ $lb }}">{{ __('Category') }}</label>
                            <select wire:model="category_id" class="{{ $in }}">
                                <option value="">—</option>
                                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ __($c->name) }}</option>@endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-3">
                            <label class="{{ $lb }}">{{ __('Shelf') }}</label>
                            <input type="text" wire:model="shelf" placeholder="{{ __('e.g. A1') }}" class="{{ $in }}">
                        </div>
                        <div class="sm:col-span-6">
                            <label class="{{ $lb }}">{{ __('ISBN / Barcode') }} <span class="font-normal text-gray-500">{{ __('(scan the ISBN; empty = make one)') }}</span></label>
                            <div class="mt-1 flex gap-2">
                                <input type="text" wire:model="barcode" x-on:keydown.enter.prevent class="block w-full rounded border-0 py-2 font-mono ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-indigo-600">
                                <button type="button" wire:click="generateBarcode" class="shrink-0 rounded bg-white px-3 text-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Generate') }}</button>
                            </div>
                            @error('barcode') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Selling price') }} *</label>
                            <input type="number" min="0" wire:model="price" class="{{ $in }}">
                            @error('price') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Cost price') }}</label>
                            <input type="number" min="0" wire:model="cost" class="{{ $in }}">
                            @error('cost') <span class="{{ $er }}">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            @if ($editingId)
                                <label class="{{ $lb }}">{{ __('Stock') }}</label>
                                <p class="mt-2 text-lg font-bold">{{ $stock }}</p>
                                <p class="text-xs text-gray-500">{{ __('Change stock with a purchase or the stock log.') }}</p>
                            @else
                                <label class="{{ $lb }}">{{ __('Copies in stock') }} *</label>
                                <input type="number" min="0" wire:model="stock" class="{{ $in }}">
                                @error('stock') <span class="{{ $er }}">{{ $message }}</span> @enderror
                            @endif
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lb }}">{{ __('Low stock alert') }}</label>
                            <input type="number" min="0" wire:model="low_stock_alert" placeholder="{{ __('e.g. 2') }}" class="{{ $in }}">
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t px-6 py-4">
                        <button type="button" wire:click="closeForm" class="rounded bg-white px-4 py-2 text-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Cancel') }}</button>
                        <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-sm text-white">{{ __('Save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
