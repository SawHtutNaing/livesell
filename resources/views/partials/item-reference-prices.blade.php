<div class="mt-2 rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700">
    <div class="flex flex-wrap gap-x-5 gap-y-1">
        <span>{{ __('Retail price') }}: <strong>{{ isset($prices['retail']) ? number_format($prices['retail'], 2) : '—' }}</strong></span>
        <span>{{ __('Wholesale price') }}: <strong>{{ isset($prices['wholesale']) ? number_format($prices['wholesale'], 2) : '—' }}</strong></span>
    </div>
    <p class="mt-1 text-gray-500">{{ __('Retail price is filled automatically. You can edit the sell price.') }}</p>
</div>
