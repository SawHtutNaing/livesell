<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Expense Groups') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-start sm:justify-end mb-4">
                        @can('expenses.create')
                        <a href="{{ route('expense-groups.create') }}" class="block w-full sm:w-auto text-center rounded-md bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 transition-colors duration-200">
                            {{ __('Create Expense Group') }}
                        </a>
                        @endcan
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-auto w-full">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left">{{ __('ID') }}</th>
                                    <th class="px-4 py-2 text-left">{{ __('Name') }}</th>
                                    <th class="px-4 py-2 text-left">{{ __('Description') }}</th>
                                    <th class="px-4 py-2 text-left">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenseGroups as $group)
                                    <tr>
                                        <td class="border px-4 py-2">{{ $group->id }}</td>
                                        <td class="border px-4 py-2">{{ $group->name }}</td>
                                        <td class="border px-4 py-2">{{ $group->description }}</td>
                                        <td class="border px-4 py-2">
                                            <div class="flex flex-col sm:flex-row sm:space-x-2 space-y-1 sm:space-y-0">
                                                @can('expenses.edit')
                                                <a href="{{ route('expense-groups.edit', $group) }}" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-1 px-2 rounded text-center">{{ __('Edit') }}</a>
                                                @endcan
                                                @can('expenses.delete')
                                                <button wire:click="delete({{ $group->id }})" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-center">{{ __('Delete') }}</button>
                                                @endcan
                                                <a href="{{ route('expense-groups.details.list', $group) }}" class="bg-green-500 hover:bg-green-700 text-white font-bold py-1 px-2 rounded text-center">{{ __('Details') }}</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $expenseGroups->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
