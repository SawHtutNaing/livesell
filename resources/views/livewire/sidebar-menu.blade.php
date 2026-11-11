<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Sidebar Menu') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8"
             x-data="sidebarMenuEditor(@js($rows))">

            <div class="bg-white shadow-sm sm:rounded-lg p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-gray-900">{{ __('Order and show / hide the sidebar links') }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ __('Drag a row by its handle, or use the arrows. Switch a link off to hide it from the sidebar for everyone in this shop.') }}</p>
                    </div>
                    <span x-show="dirty" x-cloak class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">{{ __('Not saved yet') }}</span>
                </div>

                <ul x-ref="list" wire:ignore class="mt-4 divide-y divide-gray-100 rounded-md ring-1 ring-gray-200">
                    <template x-for="(row, i) in rows" :key="row.key">
                        <li class="menu-row flex items-center gap-3 bg-white px-3 py-2.5"
                            :class="row.visible ? '' : 'bg-gray-50'">
                            <button type="button" class="drag-handle cursor-grab touch-none rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-700 active:cursor-grabbing" :aria-label="@js(__('Drag to move'))">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M7 4a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm0 6a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-1.5 7.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM16 4a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-1.5 7.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM16 16a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                            </button>
                            <span class="w-6 text-right text-xs tabular-nums text-gray-400" x-text="i + 1"></span>
                            <svg class="h-5 w-5 shrink-0" :class="row.visible ? 'text-gray-700' : 'text-gray-300'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" x-html="row.icon"></svg>
                            <span class="min-w-0 flex-1 truncate text-sm" :class="row.visible ? 'text-gray-900' : 'text-gray-400 line-through'" x-text="row.label"></span>

                            <div class="flex items-center gap-1">
                                <button type="button" @click="move(i, -1)" :disabled="i === 0" class="rounded p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30" :aria-label="@js(__('Move up'))">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 17a.75.75 0 01-.75-.75V5.612L5.29 9.77a.75.75 0 01-1.08-1.04l5.25-5.5a.75.75 0 011.08 0l5.25 5.5a.75.75 0 11-1.08 1.04l-3.96-4.158V16.25A.75.75 0 0110 17z" clip-rule="evenodd"/></svg>
                                </button>
                                <button type="button" @click="move(i, 1)" :disabled="i === rows.length - 1" class="rounded p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30" :aria-label="@js(__('Move down'))">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v10.638l3.96-4.158a.75.75 0 111.08 1.04l-5.25 5.5a.75.75 0 01-1.08 0l-5.25-5.5a.75.75 0 111.08-1.04l3.96 4.158V3.75A.75.75 0 0110 3z" clip-rule="evenodd"/></svg>
                                </button>
                                {{-- Show / hide switch --}}
                                <button type="button" role="switch" :aria-checked="row.visible" @click="row.visible = !row.visible; dirty = true"
                                        class="relative ml-2 inline-flex h-6 w-11 shrink-0 rounded-full transition-colors"
                                        :class="row.visible ? 'bg-indigo-600' : 'bg-gray-300'">
                                    <span class="inline-block h-5 w-5 translate-y-0.5 rounded-full bg-white shadow transition-transform"
                                          :class="row.visible ? 'translate-x-5' : 'translate-x-0.5'"></span>
                                </button>
                            </div>
                        </li>
                    </template>
                </ul>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" wire:click="$dispatch('swal:confirm', [{ title: @js(__('Reset the sidebar?')), text: @js(__('All links come back in the original order.')), icon: 'question', confirmButtonText: @js(__('Reset to default')), onConfirm: 'sidebarMenuReset' }])"
                            class="rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-700 ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
                        {{ __('Reset to default') }}
                    </button>
                    <button type="button" @click="save()" :disabled="saving"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-60">
                        <span x-text="saving ? @js(__('Saving…')) : @js(__('Save menu'))"></span>
                    </button>
                </div>
                <p class="mt-3 text-xs text-gray-500">{{ __('Hiding a link only removes it from the sidebar. Who may open each page is still set on the Permissions page.') }}</p>
            </div>
        </div>
    </div>

</div>
