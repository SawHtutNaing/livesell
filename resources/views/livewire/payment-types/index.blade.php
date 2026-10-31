<div>
    <div class="p-4 bg-white border-b border-gray-200">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold">{{ __('Payment Types') }}</h2>
            @can('payment_types.create')
            <button wire:click="create()" class="px-4 py-2 bg-blue-500 text-white rounded-md">{{ __('Create Payment Type') }}</button>
            @endcan
        </div>
        <div class="mt-4">
            <input wire:model.live="search" type="text" placeholder="{{ __('Search payment types...') }}" class="w-full px-4 py-2 border rounded-md">
        </div>
    </div>

    <div class="p-4">
        @if (session()->has('message'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ session('message') }}</span>
            </div>
        @endif

        @if($isOpen)
            @include('livewire.payment-types.create')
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
                        {{ __('Invoices') }}
                    </th>
                    <th scope="col" class="relative px-6 py-3">
                        <span class="sr-only">{{ __('Edit') }}</span>
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($paymentTypes as $paymentType)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm text-gray-900">{{ $paymentType->name }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ number_format($paymentType->invoices_count) }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            @can('payment_types.edit')
                            <button wire:click="edit({{ $paymentType->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                            @endcan
                            @can('payment_types.delete')
                            <button wire:click="delete({{ $paymentType->id }})" class="text-red-600 hover:text-red-900 ml-4">{{ __('Delete') }}</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-sm text-gray-500">{{ __('No payment types yet. Add one with “Create Payment Type”, e.g. COD or Bank transfer.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
                </div>
            </div>
        </div>

        <div class="mt-4">
            {{ $paymentTypes->links() }}
        </div>
    </div>
</div>
