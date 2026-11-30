@if ($item->aliases->isNotEmpty())
    <div class="mt-1 flex flex-wrap gap-1">
        @foreach ($item->aliases->take(3) as $itemAlias)
            <span class="cc-alias max-w-full break-words">{{ $itemAlias->alias }}</span>
        @endforeach
        @if ($item->aliases->count() > 3)
            <span class="text-xs text-gray-500">+{{ $item->aliases->count() - 3 }}</span>
        @endif
    </div>
@endif
