    <!-- Hidden Canvas -->
    <canvas id="invoiceCanvas" style="position:absolute; left:-9999px;"></canvas>

    <!-- Status Modal -->
    <div id="statusModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white md:w-96">
            <div class="mt-3 text-center">
                <div id="statusIcon" class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-blue-100">
                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg leading-6 font-medium text-gray-900 mt-2" id="statusTitle">{{ __('Connecting...') }}</h3>
                <div class="mt-2 px-7 py-3">
                    <p class="text-sm text-gray-500" id="statusMessage">{{ __('Please wait...') }}</p>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="closeModal" class="hidden px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-600">
                        {{ __('Close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
