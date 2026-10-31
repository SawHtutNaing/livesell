<div class="fixed z-50 inset-0 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="points-title">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75" wire:click="closePoints"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-lg bg-white shadow-xl">
            <div class="flex items-start justify-between border-b px-6 py-4">
                <div>
                    <h3 id="points-title" class="text-lg font-semibold text-gray-900">{{ $pointsBuyer->name }}</h3>
                    <p class="text-sm text-gray-500">{{ $pointsBuyer->phone }}</p>
                </div>
                <div class="text-right">
                    <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Points') }}</p>
                    <p class="text-2xl font-bold text-amber-700">{{ number_format($pointsBuyer->points) }}</p>
                </div>
            </div>

            @can('buyers.edit')
                <form wire:submit.prevent="adjustPoints" class="grid grid-cols-1 gap-3 border-b px-6 py-4 sm:grid-cols-6 sm:items-end">
                    <div class="sm:col-span-2">
                        <label for="pointsChange" class="block text-xs font-medium text-gray-700">{{ __('Add (50) or take off (-20)') }}</label>
                        <input type="number" step="1" inputmode="numeric" wire:model="pointsChange" id="pointsChange" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-amber-500 sm:text-sm">
                        @error('pointsChange') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label for="pointsNote" class="block text-xs font-medium text-gray-700">{{ __('Reason') }}</label>
                        <input type="text" wire:model="pointsNote" id="pointsNote" placeholder="{{ __('e.g. Birthday gift, gift exchanged') }}" class="mt-1 block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-amber-500 sm:text-sm">
                        @error('pointsNote') <span class="text-red-600 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-1">
                        <button type="submit" class="w-full rounded-md bg-amber-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-amber-500">{{ __('Save') }}</button>
                    </div>
                </form>
            @endcan

            <div class="max-h-96 overflow-y-auto px-6 py-4">
                <h4 class="text-sm font-semibold text-gray-900">{{ __('History') }}</h4>
                <table class="mt-2 min-w-full divide-y divide-gray-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                            <th class="py-2 pr-3">{{ __('Date') }}</th>
                            <th class="py-2 pr-3">{{ __('What') }}</th>
                            <th class="py-2 pr-3 text-right">{{ __('Points') }}</th>
                            <th class="py-2 pr-3 text-right">{{ __('Balance') }}</th>
                            <th class="py-2">{{ __('By') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($pointLogs as $log)
                            <tr>
                                <td class="py-2 pr-3 whitespace-nowrap text-gray-600">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                <td class="py-2 pr-3 text-gray-900">
                                    {{ __(\App\Models\BuyerPointLog::TYPES[$log->type] ?? $log->type) }}
                                    @if ($log->invoice_number)
                                        <span class="text-gray-500">· {{ $log->invoice_number }}</span>
                                    @endif
                                    @if ($log->note)
                                        <span class="block text-xs text-gray-500">{{ $log->note }}</span>
                                    @endif
                                </td>
                                <td class="py-2 pr-3 text-right font-semibold whitespace-nowrap {{ $log->change > 0 ? 'text-green-700' : 'text-red-600' }}">
                                    {{ $log->change > 0 ? '+' : '' }}{{ number_format($log->change) }}
                                </td>
                                <td class="py-2 pr-3 text-right text-gray-700">{{ number_format($log->balance_after) }}</td>
                                <td class="py-2 text-gray-600">{{ $log->user->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-gray-500">{{ __('No points yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end border-t px-6 py-3">
                <button type="button" wire:click="closePoints" class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
