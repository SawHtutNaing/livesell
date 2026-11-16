<div>
    <div class="p-4 bg-white border-b border-gray-200">
        <div class="flex flex-wrap gap-3 justify-between items-center">
            <h2 class="text-2xl font-bold">{{ __('Shop Accounts') }}</h2>
            <div class="flex gap-2">
                <button wire:click="create()" class="px-4 py-2 bg-blue-500 text-white rounded-md text-sm">{{ __('New Shop Account') }}</button>
            </div>
        </div>
        <div class="mt-4">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ __('Search shops...') }}" class="w-full px-4 py-2 border rounded-md">
        </div>
    </div>

    <div class="p-4">
        @if ($isOpen)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg bg-white rounded-lg shadow-xl p-6 max-h-full overflow-y-auto">
                    <h3 class="text-lg font-semibold mb-4">{{ $tenantId ? __('Edit Shop Account') : __('New Shop Account') }}</h3>

                    <form wire:submit="save" class="space-y-4">
                        <div>
                            <label for="tenant-name" class="block text-sm font-medium text-gray-700">{{ __('Shop name') }}</label>
                            <input id="tenant-name" wire:model="name" type="text" class="mt-1 w-full px-3 py-2 border rounded-md">
                            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="tenant-status" class="block text-sm font-medium text-gray-700">{{ __('Status') }}</label>
                                <select id="tenant-status" wire:model="status" class="mt-1 w-full px-3 py-2 border rounded-md">
                                    <option value="active">{{ __('Active') }}</option>
                                    <option value="suspended">{{ __('Suspended') }}</option>
                                </select>
                                @error('status') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="tenant-expires" class="block text-sm font-medium text-gray-700">{{ __('Paid until') }}</label>
                                <input id="tenant-expires" wire:model="expires_at" type="date" class="mt-1 w-full px-3 py-2 border rounded-md">
                                <p class="text-xs text-gray-500 mt-1">{{ __('Leave empty for no expiry.') }}</p>
                                @error('expires_at') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @unless ($tenantId)
                            <div class="pt-2 border-t">
                                <p class="text-sm font-medium text-gray-700 mb-2">{{ __('Shop admin login') }}</p>
                                <div class="space-y-3">
                                    <div>
                                        <label for="admin-name" class="block text-sm text-gray-700">{{ __('Name') }}</label>
                                        <input id="admin-name" wire:model="admin_name" type="text" class="mt-1 w-full px-3 py-2 border rounded-md">
                                        @error('admin_name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label for="admin-email" class="block text-sm text-gray-700">{{ __('Email') }}</label>
                                        <input id="admin-email" wire:model="admin_email" type="email" class="mt-1 w-full px-3 py-2 border rounded-md">
                                        @error('admin_email') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label for="admin-password" class="block text-sm text-gray-700">{{ __('Password') }}</label>
                                        <input id="admin-password" wire:model="admin_password" type="password" class="mt-1 w-full px-3 py-2 border rounded-md">
                                        @error('admin_password') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
                                    </div>
                                    <label for="with-demo" class="flex items-start gap-2 pt-1">
                                        <input id="with-demo" wire:model="with_demo" type="checkbox" class="mt-1 rounded border-gray-300">
                                        <span class="text-sm text-gray-700">{{ __('Fill with demo data') }}
                                            <span class="block text-xs text-gray-500">{{ __('Sample clothing items, customers, a year of invoices and expenses. Use it for demos; leave it off for a real customer.') }}</span>
                                        </span>
                                    </label>
                                </div>
                            </div>
                        @endunless

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeModal" class="px-4 py-2 border rounded-md">{{ __('Cancel') }}</button>
                            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="overflow-x-auto shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Shop') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Admin') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Users') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Paid until') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{{ __('Extras') }}</th>
                        <th class="px-6 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($tenants as $tenant)
                        <tr wire:key="tenant-{{ $tenant->id }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $tenant->name }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $tenant->users->first()?->email ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $tenant->users_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if ($tenant->isActive())
                                    <span class="px-2 py-1 rounded-full bg-green-100 text-green-800 text-xs">{{ __('Active') }}</span>
                                @elseif ($tenant->status === 'suspended')
                                    <span class="px-2 py-1 rounded-full bg-gray-200 text-gray-700 text-xs">{{ __('Suspended') }}</span>
                                @else
                                    <span class="px-2 py-1 rounded-full bg-red-100 text-red-800 text-xs">{{ __('Expired') }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">{{ $tenant->expires_at?->toDateString() ?? __('No expiry') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <div class="flex flex-col gap-1.5">
                                    @foreach (['telegram' => ['Telegram', $tenant->telegram_enabled], 'ai' => ['AI', $tenant->ai_enabled]] as $feature => [$label, $on])
                                        <button type="button" wire:click="toggleFeature({{ $tenant->id }}, '{{ $feature }}')" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}"
                                                class="flex items-center gap-2 text-left" title="{{ $feature === 'ai' ? __('AI needs Telegram; switching AI on also switches Telegram on.') : '' }}">
                                            <span class="relative inline-flex h-5 w-9 flex-none rounded-full transition {{ $on ? 'bg-indigo-600' : 'bg-gray-300' }}">
                                                <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition {{ $on ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
                                            </span>
                                            <span class="text-xs {{ $on ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ $label }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                <button wire:click="extend({{ $tenant->id }})" class="text-green-700 hover:text-green-900">{{ __('+30 days') }}</button>
                                <button wire:click="toggleStatus({{ $tenant->id }})" class="text-gray-700 hover:text-gray-900">{{ $tenant->status === 'active' ? __('Suspend') : __('Activate') }}</button>
                                <button wire:click="edit({{ $tenant->id }})" class="text-indigo-600 hover:text-indigo-900">{{ __('Edit') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">{{ __('No shop accounts yet. Create one with “New Shop Account”.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $tenants->links() }}</div>
    </div>
</div>
