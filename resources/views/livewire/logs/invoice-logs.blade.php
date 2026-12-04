<div>
    <div>
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Invoice Logs') }}</h1></x-slot>
                <p class="mt-2 text-sm text-gray-700">{{ __('A list of all activities performed on invoices.') }}</p>
            </div>
        </div>

        <div class="mt-8 flow-root">
             <div class="my-4">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by action or user name...') }}" class="block w-full sm:w-1/3 rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-brand-500 sm:text-sm">
            </div>
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                    <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                        <table class="min-w-full divide-y divide-gray-300">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('User') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Action') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Invoice ID') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Old Data') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('New Data') }}</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">{{ __('Timestamp') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @forelse ($logs as $log)
                                    <tr wire:key="{{ $log->id }}">
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">{{ $log->user->name ?? 'N/A' }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ str_replace('_', ' ', ucfirst($log->action)) }}</td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->loggable_id }}</td>
                                        <td class="whitespace-normal px-3 py-4 text-sm text-gray-500 font-mono text-xs">
                                            @if ($log->old_data)
                                                <pre>{{ json_encode($log->old_data, JSON_PRETTY_PRINT) }}</pre>
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td class="whitespace-normal px-3 py-4 text-sm text-gray-500 font-mono text-xs">
                                            @if ($log->new_data)
                                                <pre>{{ json_encode($log->new_data, JSON_PRETTY_PRINT) }}</pre>
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                            {{ __('No invoice logs found.') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
             <div class="mt-4">
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>
