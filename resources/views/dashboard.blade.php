<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    {{ __("You're logged in!") }}

                    <div class="mt-4 p-4 bg-indigo-50 rounded-lg shadow-inner">
                        <h3 class="text-lg font-semibold text-indigo-800">{{ __('This Month Target') }}</h3>
                        <div x-data="{ count: 0 }"
                             x-init="
                                const target = {{ $settings->this_month_target ?? 0 }};
                                const duration = 2000; // milliseconds
                                const start = performance.now();
                                requestAnimationFrame(function animate(time) {
                                    const progress = (time - start) / duration;
                                    count = Math.min(target, Math.floor(progress * target));
                                    if (progress < 1) {
                                        requestAnimationFrame(animate);
                                    }
                                });
                            "
                             class="text-4xl font-bold text-indigo-600 mt-2">
                            <span x-text="count.toLocaleString()"></span>
                        </div>
                    </div>

                    <div class="mt-4">
                        @can('manage-tenants')
                        <a href="{{ route('database.download') }}"
                            class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">
                            {{ __('Download Database') }}
                        </a>
                        @endcan


                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
