<div>
    <div>
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <x-slot name="header"><h1 class="text-base font-semibold leading-6 text-gray-900">{{ __('Permissions') }}</h1></x-slot>
                <p class="mt-2 text-sm text-gray-700">{{ __('Choose which pages supervisors and staff can open, and what they can do there. Admins can always do everything.') }}</p>
            </div>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-2">
            @foreach (\App\Support\Permissions::ROLES as $r)
                <button type="button" wire:click="$set('role', '{{ $r }}')"
                        class="rounded-md px-4 py-2 text-sm font-semibold shadow-sm {{ $role === $r ? 'bg-brand-500 text-white' : 'bg-white text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50' }}">
                    {{ __(ucfirst($r)) }}
                </button>
            @endforeach
        </div>

        <p class="mt-3 text-xs text-gray-500">
            <span class="font-semibold">{{ __('List') }}</span> {{ __('= can open the page. Without List, Create / Edit / Delete on that page are turned off too.') }}
        </p>

        <div class="mt-4 overflow-hidden bg-white shadow-sm ring-1 ring-black ring-opacity-5 sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="py-3 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">{{ __('Page') }}</th>
                        @foreach ($actions as $action)
                            <th class="px-2 py-3 text-center text-sm font-semibold text-gray-900 w-16 sm:w-20">{{ __(ucfirst($action)) }}</th>
                        @endforeach
                        <th class="hidden sm:table-cell px-2 py-3 w-24"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($groups as $group => $pages)
                        <tr class="bg-gray-50/60">
                            <td colspan="{{ count($actions) + 2 }}" class="py-2 pl-4 pr-3 text-xs font-semibold uppercase tracking-wide text-gray-500 sm:pl-6">{{ __($group) }}</td>
                        </tr>
                        @foreach ($pages as $page => $config)
                            <tr wire:key="perm-{{ $role }}-{{ $page }}">
                                <td class="py-3 pl-4 pr-3 text-sm text-gray-900 sm:pl-6">{{ __($config['label']) }}</td>
                                @foreach ($actions as $action)
                                    <td class="px-2 py-3 text-center">
                                        @if (in_array($action, $config['actions'], true))
                                            <input type="checkbox"
                                                   wire:model.live="grid.{{ $role }}.{{ $page }}.{{ $action }}"
                                                   class="h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-brand-500"
                                                   aria-label="{{ $config['label'] }} {{ $action }}">
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="hidden sm:table-cell px-2 py-3 text-right text-xs whitespace-nowrap">
                                    <button type="button" wire:click="toggleAll('{{ $page }}', true)" class="text-indigo-600 hover:text-indigo-900">{{ __('All') }}</button>
                                    <button type="button" wire:click="toggleAll('{{ $page }}', false)" class="ml-2 text-gray-500 hover:text-gray-700">{{ __('None') }}</button>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
            <button type="button" wire:click="resetDefaults" wire:confirm="Reset supervisor and staff permissions to the default?"
                    class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                {{ __('Reset to default') }}
            </button>
            <button type="button" wire:click="save"
                    class="rounded-md bg-brand-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-600">
                {{ __('Save permissions') }}
            </button>
        </div>
    </div>
</div>
