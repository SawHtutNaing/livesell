<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Expense Details for') }} {{ $expenseGroup->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-4 space-y-4 sm:space-y-0">
                        <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4 w-full sm:w-auto">
                            <input type="text" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by name or description...') }}" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm">
                            <input type="date" wire:model.live="startDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" title="{{ __('Start Date') }}">
                            <input type="date" wire:model.live="endDate" class="block w-full rounded-md border-0 py-1.5 text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm" title="{{ __('End Date') }}">
                        </div>
                        <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2 w-full sm:w-auto">
                            <button wire:click="export" class="block w-full sm:w-auto rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600 text-center">{{ __('Export to Excel') }}</button>
                            @can('expenses.create')
                            <a href="{{ route('expense-groups.details.create', $expenseGroup) }}" class="block w-full sm:w-auto bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-center">
                                {{ __('Add Expense Detail') }}
                            </a>
                            @endcan
                        </div>
                    </div>
                    @if (session()->has('message'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative" role="alert">
                            <span class="block sm:inline">{{ session('message') }}</span>
                        </div>
                    @endif
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2">{{ __('ID') }}</th>
                                    <th class="px-4 py-2">{{ __('Name') }}</th>
                                    <th class="px-4 py-2">{{ __('Amount') }}</th>
                                    <th class="px-4 py-2">{{ __('Date') }}</th>
                                    <th class="px-4 py-2">{{ __('Description') }}</th>
                                    <th class="px-4 py-2">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenseDetails as $detail)
                                    <tr>
                                        <td class="border px-4 py-2">{{ $detail->id }}</td>
                                        <td class="border px-4 py-2">{{ $detail->name }}</td>
                                        <td class="border px-4 py-2">{{ $detail->amount }}</td>
                                        <td class="border px-4 py-2">{{ $detail->date->format('Y-m-d') }}</td>
                                        <td class="border px-4 py-2">{{ $detail->description }}</td>
                                        <td class="border px-4 py-2">
                                            @can('expenses.edit')
                                            <a href="{{ route('expense-details.edit', $detail) }}" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-1 px-2 rounded">{{ __('Edit') }}</a>
                                            @endcan
                                            @can('expenses.delete')
                                            <button wire:click="delete({{ $detail->id }})" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded">{{ __('Delete') }}</button>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $expenseDetails->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
