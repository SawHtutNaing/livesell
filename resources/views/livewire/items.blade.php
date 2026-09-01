<div>
    <!-- Desktop table -->
<div class="hidden sm:block -mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
        <div class="shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        @can('manage-items')
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Stock Log</th>
                        @endcan
                        <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">Image</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Name</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Category</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Owner</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Code</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Date</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Quantity</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Left Stock</th>
                        <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Original Price</th>
                        <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-6">
                            @can('manage-items')<span class="sr-only">Edit</span>@endcan
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($items as $item)
                        <tr wire:key="{{ $item->id }}">
                            @can('manage-items')
                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm sm:pl-6">
                                <a href="{{ route('items.logs', $item) }}" wire:navigate
                                   class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-100">
                                    Log
                                </a>
                            </td>
                            @endcan
                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900">
                                @if ($item->image)
                                    <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}" class="h-20 w-20 object-cover rounded-lg">
                                @else
                                    <div class="h-20 w-20 rounded-lg bg-gray-200 flex items-center justify-center">
                                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l-1.586-1.586a2 2 0 00-2.828 0L6 14m6-6v6m0 0v6m0-6h6m-6 0H6"></path>
                                        </svg>
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900">{{ $item->name }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->category?->name }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->owner?->name }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->code }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->input_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->quantity }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ $item->left_stock }}</td>
                            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">{{ number_format($item->each_price, 2) }}</td>
                            <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-6">
                                @can('manage-items')
                                <button wire:click="edit({{ $item->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                                <button wire:click="delete({{ $item->id }})" class="ml-4 text-red-600 hover:text-red-900">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-3 py-4 text-sm text-gray-500 text-center">No items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
      </div>

    <div class="mt-4 bg-white px-4 py-3 rounded-lg shadow-sm ring-1 ring-black ring-opacity-5">
        {{ $items->links() }}
    </div>
</div>

<!-- Mobile cards -->
<div class="sm:hidden space-y-3">
    @forelse ($items as $item)
        <div wire:key="mobile-{{ $item->id }}" class="bg-white rounded-lg shadow-sm ring-1 ring-black ring-opacity-5 p-4">
            <div class="flex gap-3">
                @if ($item->image)
                    <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}" class="h-16 w-16 object-cover rounded-lg flex-shrink-0">
                @else
                    <div class="h-16 w-16 rounded-lg bg-gray-200 flex-shrink-0"></div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate">{{ $item->name }}</p>
                    <p class="text-xs text-gray-500">{{ $item->code }} &middot; {{ $item->category?->name }}</p>
                    <p class="text-xs text-gray-500">{{ $item->owner?->name }} &middot; {{ $item->input_date->format('d/m/Y') }}</p>
                </div>
            </div>
            <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                <div><dt class="text-gray-500 text-xs">Qty</dt><dd class="font-medium">{{ $item->quantity }}</dd></div>
                <div><dt class="text-gray-500 text-xs">Left</dt><dd class="font-medium">{{ $item->left_stock }}</dd></div>
                <div><dt class="text-gray-500 text-xs">Price</dt><dd class="font-medium">{{ number_format($item->each_price, 2) }}</dd></div>
            </dl>
            @can('manage-items')
            <div class="mt-3 flex justify-end gap-x-4 text-sm font-medium">
                <a href="{{ route('items.logs', $item) }}" wire:navigate class="text-gray-700">Log</a>
                <button wire:click="edit({{ $item->id }})" class="text-indigo-600">Edit</button>
                <button wire:click="delete({{ $item->id }})" class="text-red-600">Delete</button>
            </div>
            @endcan
        </div>
    @empty
        <p class="text-sm text-gray-500 text-center py-4">No items found.</p>
    @endforelse
</div>

</div>
