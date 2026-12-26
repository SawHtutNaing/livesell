<div class="cc-pager">
    @if ($paginator->hasPages())
        @php
            $name = $paginator->getPageName();
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $scrollTo ??= 'body';
        @endphp
        <nav aria-label="{{ __('Pagination Navigation') }}" class="cc-pager-nav"
             @if ($scrollTo !== false)
                 x-on:click="if ($event.target.closest('button')) document.querySelector(@js($scrollTo))?.scrollIntoView()"
             @endif>
            <span class="cc-pager-count text-sm text-gray-600">
                {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} / {{ $paginator->total() }}
            </span>
            <button type="button" wire:click="previousPage('{{ $name }}')" wire:loading.attr="disabled"
                    aria-label="{{ __('Previous') }}" @disabled($paginator->onFirstPage())>
                <span aria-hidden="true">‹</span><span class="cc-pager-text">{{ __('Previous') }}</span>
            </button>
            <span class="cc-pager-current" aria-live="polite">
                <span class="sr-only">{{ __('Page') }}</span> {{ $current }} / {{ $last }}
            </span>
            <div class="cc-pager-numbers">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-hidden="true">…</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $current)
                                <span aria-current="page">{{ $page }}</span>
                            @else
                                <button type="button" wire:key="pager-{{ $name }}-{{ $page }}"
                                        wire:click="gotoPage({{ $page }}, '{{ $name }}')" wire:loading.attr="disabled"
                                        aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>
            <button type="button" wire:click="nextPage('{{ $name }}')" wire:loading.attr="disabled"
                    aria-label="{{ __('Next') }}" @disabled(! $paginator->hasMorePages())>
                <span class="cc-pager-text">{{ __('Next') }}</span><span aria-hidden="true">›</span>
            </button>
        </nav>
    @endif
</div>
