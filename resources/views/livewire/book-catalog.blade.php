<div class="min-h-screen">
    {{-- ============ App bar ============ --}}
    <header class="bg-indigo-600 text-white shadow-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ url('/') }}" class="flex items-center gap-2">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span class="text-lg font-bold">{{ $shopName }}</span>
            </a>
            <div class="flex items-center gap-3">
                @include('partials.locale-switch', ['onDark' => true])
                @auth
                    <a href="{{ route('pos') }}" class="rounded px-3 py-1.5 text-sm text-white ring-1 ring-white/40 hover:bg-white/10">{{ __('Sell') }}</a>
                @else
                    <a href="{{ route('login') }}" class="rounded px-3 py-1.5 text-sm text-white/90 hover:bg-white/10">{{ __('Staff login') }}</a>
                @endauth
            </div>
        </div>

        {{-- Search --}}
        <div class="mx-auto max-w-6xl px-4 pb-6 pt-2">
            <h1 class="text-2xl font-bold sm:text-3xl">{{ __('Find a book') }}</h1>
            <p class="mt-1 text-sm text-white/80">{{ __(':n books — English books and Japanese learning books (JLPT N5–N1).', ['n' => number_format($total)]) }}</p>
            <div class="relative mt-4">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                <input type="search" wire:model.live.debounce.300ms="search" autofocus
                       placeholder="{{ __('Title, author, publisher or ISBN') }}"
                       class="block w-full rounded border-0 bg-white py-3.5 pl-12 pr-4 text-base text-gray-900 shadow-md placeholder:text-gray-500 focus:ring-2 focus:ring-indigo-200">
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        {{-- ============ Filters (Material chips) ============ --}}
        <div class="flex flex-wrap items-center gap-2">
            @php $chip = 'rounded-full px-3 py-1.5 text-sm ring-1 ring-inset transition'; $on = 'bg-indigo-600 text-white ring-indigo-600'; $off = 'bg-white text-gray-700 ring-gray-300 hover:bg-gray-50'; @endphp
            <button type="button" wire:click="$set('language', '')" class="{{ $chip }} {{ $language === '' ? $on : $off }}">{{ __('All') }}</button>
            @foreach ($languages as $lang)
                <button type="button" wire:click="$set('language', @js($lang))" class="{{ $chip }} {{ $language === $lang ? $on : $off }}">{{ __($lang) }}</button>
            @endforeach
            <span class="mx-1 h-5 w-px bg-gray-300"></span>
            @foreach ($levels as $lvl)
                <button type="button" wire:click="$set('level', @js($level === $lvl ? '' : $lvl))" class="{{ $chip }} {{ $level === $lvl ? 'bg-teal-700 text-white ring-teal-700' : $off }}">{{ $lvl }}</button>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <select wire:model.live="categoryId" class="rounded border-0 py-1.5 text-sm ring-1 ring-inset ring-gray-300">
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ __($c->name) }}</option>
                @endforeach
            </select>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" wire:model.live="inStock" class="rounded border-gray-300 text-indigo-600">
                {{ __('In stock only') }}
            </label>
            @if ($search !== '' || $language !== '' || $level !== '' || $categoryId !== '' || $inStock)
                <button type="button" wire:click="clearFilters" class="text-sm text-indigo-700 hover:underline">{{ __('Clear') }}</button>
            @endif
            <span class="ml-auto text-sm text-gray-500" wire:loading.remove>{{ __(':n found', ['n' => number_format($books->total())]) }}</span>
            <span class="ml-auto text-sm text-gray-500" wire:loading>{{ __('Searching…') }}</span>
        </div>

        {{-- ============ Results ============ --}}
        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($books as $book)
                @php
                    // A coloured spine instead of a cover photo; the colour follows the book's language
                    $spine = ['Japanese' => 'bg-rose-700', 'English' => 'bg-indigo-700', 'Myanmar' => 'bg-amber-700'][$book->language] ?? 'bg-slate-700';
                    $price = $prices[$book->id] ?? null;
                @endphp
                <article wire:key="book-{{ $book->id }}" class="flex overflow-hidden rounded bg-white shadow-sm">
                    <div class="flex w-16 shrink-0 flex-col items-center justify-between py-3 text-white {{ $spine }}">
                        <span class="text-xs font-bold tracking-wider">{{ $book->language ? mb_strtoupper(mb_substr($book->language, 0, 2)) : 'BK' }}</span>
                        @if ($book->level)
                            <span class="rounded bg-white/20 px-1.5 py-0.5 text-xs font-bold">{{ $book->level }}</span>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col p-4">
                        <h2 class="text-base font-bold leading-snug text-gray-900">{{ $book->name }}</h2>
                        @if ($book->author)<p class="mt-0.5 truncate text-sm text-gray-600">{{ $book->author }}</p>@endif
                        <p class="mt-1 truncate text-xs text-gray-500">
                            {{ collect([$book->publisher, $book->published_year, $book->category ? __($book->category->name) : null])->filter()->implode(' · ') }}
                        </p>
                        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
                            <div>
                                @if ($book->left_stock > 2)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2 py-0.5 text-xs text-green-800 ring-1 ring-inset ring-green-600/20">● {{ __('In stock') }}</span>
                                @elseif ($book->left_stock > 0)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs text-amber-800 ring-1 ring-inset ring-amber-600/20">● {{ __('Only :n left', ['n' => $book->left_stock]) }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600">{{ __('Out of stock') }}</span>
                                @endif
                                @if ($book->shelf && $book->left_stock > 0)
                                    <span class="ml-1 text-xs text-gray-500">{{ __('Shelf :s', ['s' => $book->shelf]) }}</span>
                                @endif
                            </div>
                            @if ($price !== null)
                                <p class="whitespace-nowrap text-lg font-bold text-indigo-700">{{ number_format($price) }} <span class="text-xs">{{ $currency }}</span></p>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded bg-white p-10 text-center text-gray-500 shadow-sm">{{ __('No books found. Try another word.') }}</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $books->links() }}</div>
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-sm text-gray-600">
            <span>{{ $shopName }}</span>
            @if ($shopPhone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $shopPhone) }}" class="font-bold text-indigo-700">{{ __('Call') }} {{ $shopPhone }}</a>
            @endif
        </div>
    </footer>
</div>
