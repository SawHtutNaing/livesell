@php
    $livewire = $livewire ?? false;
    $cursor = method_exists($paginator, 'getCursorName');
    $numbered = method_exists($paginator, 'lastPage');
    $pageName = $cursor ? $paginator->getCursorName() : $paginator->getPageName();
    $scrollTo = $scrollTo ?? '#main-content';
    $scroll = $livewire && $scrollTo !== false
        ? 'document.querySelector('.\Illuminate\Support\Js::from($scrollTo).')?.scrollIntoView({ block: "start" })'
        : '';
    $previousAction = $cursor
        ? 'setPage('.\Illuminate\Support\Js::from($paginator->previousCursor()?->encode()).', '.\Illuminate\Support\Js::from($pageName).')'
        : 'previousPage('.\Illuminate\Support\Js::from($pageName).')';
    $nextAction = $cursor
        ? 'setPage('.\Illuminate\Support\Js::from($paginator->nextCursor()?->encode()).', '.\Illuminate\Support\Js::from($pageName).')'
        : 'nextPage('.\Illuminate\Support\Js::from($pageName).')';
    $pages = [];
    if ($numbered) {
        $last = $paginator->lastPage();
        $current = $paginator->currentPage();
        $start = max(1, min($current - 1, $last - 4));
        $end = min($last, max($current + 1, 5));
        $pages = array_values(array_unique([1, ...range($start, $end), $last]));
    }
@endphp

<div class="cc-pagination-container">
    @if ($paginator->hasPages())
        <nav class="cc-pagination" aria-label="{{ __('Pagination Navigation') }}">
            @if ($numbered)
                <p class="cc-pagination-summary">
                    {{ __('Showing') }} <span>{{ $paginator->firstItem() ?? 0 }}</span>
                    {{ __('to') }} <span>{{ $paginator->lastItem() ?? 0 }}</span>
                    {{ __('of') }} <span>{{ $paginator->total() }}</span> {{ __('results') }}
                </p>
            @endif
            <div class="cc-pagination-controls">
                <x-pagination-control :livewire="$livewire" :action="$previousAction" :url="$paginator->previousPageUrl()"
                    :disabled="$paginator->onFirstPage()" :label="__('Previous page')" :scroll="$scroll" rel="prev">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m12 5-5 5 5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    @unless ($numbered)<span>{{ __('Previous page') }}</span>@endunless
                </x-pagination-control>
                @if ($numbered)
                    <span class="cc-pagination-mobile">{{ __('Page :current of :last', ['current' => $current, 'last' => $last]) }}</span>
                    <div class="cc-pagination-pages">
                        @foreach ($pages as $index => $page)
                            @if ($index > 0 && $page - $pages[$index - 1] > 1)
                                <span class="cc-pagination-ellipsis" aria-hidden="true">…</span>
                            @endif
                            <span @if($livewire) wire:key="paginator-{{ $pageName }}-{{ $page }}" @endif>
                                <x-pagination-control :livewire="$livewire"
                                    :action="'gotoPage('.$page.', '.\Illuminate\Support\Js::from($pageName).')'"
                                    :url="$paginator->url($page)" :current="$page === $current"
                                    :label="__('Go to page :page', ['page' => $page])" :scroll="$scroll">{{ $page }}</x-pagination-control>
                            </span>
                        @endforeach
                    </div>
                @endif
                <x-pagination-control :livewire="$livewire" :action="$nextAction" :url="$paginator->nextPageUrl()"
                    :disabled="! $paginator->hasMorePages()" :label="__('Next page')" :scroll="$scroll" rel="next">
                    @unless ($numbered)<span>{{ __('Next page') }}</span>@endunless
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="m8 5 5 5-5 5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </x-pagination-control>
            </div>
        </nav>
    @endif
</div>
