@props(['livewire' => false, 'action' => null, 'url' => null, 'label' => null, 'disabled' => false, 'current' => false, 'scroll' => '', 'rel' => null])

@if ($disabled || $current)
    <span class="cc-pagination-link {{ $current ? 'cc-pagination-current' : 'cc-pagination-disabled' }}"
          @if($current) aria-current="page" @else aria-disabled="true" @endif
          @if($label) aria-label="{{ $label }}" @endif>{{ $slot }}</span>
@elseif ($livewire)
    <button type="button" class="cc-pagination-link" wire:click="{{ $action }}" wire:loading.attr="disabled"
            @if($scroll !== '') x-on:click="{{ $scroll }}" @endif
            @if($label) aria-label="{{ $label }}" @endif>{{ $slot }}</button>
@else
    <a href="{{ $url }}" class="cc-pagination-link" @if($rel) rel="{{ $rel }}" @endif
       @if($label) aria-label="{{ $label }}" @endif>{{ $slot }}</a>
@endif
