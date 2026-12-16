<div>
    <div class="p-4 bg-white border-b border-gray-200">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold">{{ __('Buyers') }}</h2>
            @can('buyers.create')
            <button wire:click="create()" class="px-4 py-2 bg-blue-500 text-white rounded-md">{{ __('Create Buyer') }}</button>
            @endcan
        </div>
        <div class="mt-4">
            <input wire:model.live="search" type="text" placeholder="{{ __('Search by name or phone...') }}" class="w-full px-4 py-2 border rounded-md">
        </div>
    </div>

    <div class="p-4">
        @if (session()->has('message'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('message') }}</span>
            </div>
        @endif

        @if($isOpen)
            @include('livewire.buyers.create')
        @endif

        @if($loyaltyEnabled && $pointsBuyer)
            @include('livewire.buyers.points')
        @endif

        <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
            <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        {{ __('Name') }}
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        {{ __('Address') }}
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        {{ __('Phone') }}
                    </th>
                    @if ($loyaltyEnabled)
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                        {{ __('Points') }}
                    </th>
                    @endif
                    <th scope="col" class="relative px-6 py-3">
                        <span class="sr-only">{{ __('Edit') }}</span>
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach ($buyers as $buyer)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $buyer->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $buyer->address }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $buyer->phone }}</div>
                        </td>
                        @if ($loyaltyEnabled)
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            @if ($loyaltyEnabled)
                            <button wire:click="openPoints({{ $buyer->id }})" class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-sm font-semibold text-amber-800 hover:bg-amber-200">
                            @endif
                                {{ number_format($buyer->points) }}
                            </button>
                        </td>
                        @endif
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            @if ($loyaltyEnabled)
                            <button wire:click="openPoints({{ $buyer->id }})" class="text-amber-700 hover:text-amber-900 mr-4">{{ __('Points') }}</button>
                            @endif
                            @can('buyers.edit')
                            <button wire:click="edit({{ $buyer->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                            @endcan
                            @can('buyers.delete')
                            <button wire:click="delete({{ $buyer->id }})" class="text-red-600 hover:text-red-900 ml-4">{{ __('Delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
                </div>
            </div>
        </div>

        <div class="mt-4">
            {{ $buyers->links() }}
        </div>
    </div>
</div>
