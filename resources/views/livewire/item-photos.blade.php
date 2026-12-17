<div class="mx-auto max-w-6xl space-y-6" wire:poll.5s="refreshPhotos">
    <div class="cc-page-header">
        <div>
            <h1 class="cc-page-title text-gray-900">{{ __('Item photos') }}</h1>
            <p class="mt-2 text-lg font-semibold text-gray-800">{{ $item->name }}</p>
            <p class="cc-page-description">{{ __('Add different views of this item. Three to five clear photos is a useful starting point.') }}</p>
        </div>
        <a href="{{ route('items') }}" wire:navigate class="cc-button cc-button-ghost">{{ __('Back to items') }}</a>
    </div>

    @if (! $visionReady)
        <p class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">{{ __('Photo search is not configured or enabled yet.') }}</p>
    @endif

    @if ($errors->any())
        <ul role="alert" class="space-y-1 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
        </ul>
    @endif

    @php
        $cameraLabels = [
            'unavailable' => __('Camera access failed. Allow camera permission over HTTPS or upload photos instead.'),
            'checking' => __('Checking the camera...'),
            'dark' => __('Too dark. Move to better light.'),
            'bright' => __('Too bright. Reduce glare.'),
            'blurry' => __('Looks blurry. Hold still and wait for focus.'),
            'clear' => __('Looks clear. Ready to capture.'),
            'saved' => __('Photo added to the indexing queue.'),
            'failed' => __('The photo could not be saved. Please try again.'),
        ];
    @endphp
    <section class="cc-card space-y-4 p-4 sm:p-6" x-data="itemVisionCamera(@js($cameraLabels))">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="cc-section-title">{{ __('Take a photo') }}</h2>
            <button type="button" @click="start()" x-show="!open" @disabled(! $visionReady) class="cc-button cc-button-secondary">{{ __('Open camera') }}</button>
        </div>
        <p class="text-sm text-gray-500">{{ __('The live quality check runs on your device. Saved photos are sent to Lambda for indexing.') }}</p>
        <div x-show="open" x-cloak class="space-y-4">
            <div class="relative mx-auto overflow-hidden rounded-xl bg-gray-950" wire:ignore>
                <video x-ref="video" autoplay muted playsinline class="max-h-[30rem] w-full object-contain"></video>
                <div class="pointer-events-none absolute inset-[12%] rounded-lg border-2 border-white/70"></div>
            </div>
            <canvas x-ref="checkCanvas" class="hidden" aria-hidden="true"></canvas>
            <p role="status" class="rounded-md px-4 py-3 text-sm font-medium"
                :class="good() ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-900'" x-text="status()"></p>
            <p class="text-xs text-gray-500">{{ __('Quality readings are estimates. Review each photo; plain surfaces and backgrounds can affect the reading.') }}</p>
            <div class="cc-toolbar">
                <button type="button" @click="capture()" :disabled="busy || !stream" @disabled(! $visionReady) class="cc-button cc-button-primary">{{ __('Capture and save') }}</button>
                <button type="button" @click="stop()" class="cc-button cc-button-ghost">{{ __('Close camera') }}</button>
                <span x-show="busy" role="status" class="text-sm text-gray-500">{{ __('Uploading...') }} <span x-text="progress + '%'"></span></span>
            </div>
        </div>
        <p x-show="message" x-text="message" role="status" class="text-sm text-gray-700"></p>
    </section>

    <section class="cc-card space-y-4 p-4 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="cc-section-title">{{ __('Upload reference photos') }}</h2>
            @if ($item->image)
                <button type="button" wire:click="importCover" wire:loading.attr="disabled" @disabled(! $visionReady) class="cc-button cc-button-ghost">{{ __('Use current item image') }}</button>
            @endif
        </div>
        <p class="text-sm text-gray-500">{{ __('JPEG or PNG, up to 4 MB each. Add up to 10 at a time and 20 per item. Duplicate photos are kept once.') }}</p>
        <form wire:submit="saveUploads" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input type="file" wire:model="uploads" multiple accept="image/jpeg,image/png" @disabled(! $visionReady)
                aria-label="{{ __('Choose reference photos') }}" class="block min-w-0 flex-1 rounded-md border border-gray-300 p-2 text-sm">
            <button type="submit" wire:loading.attr="disabled" wire:target="uploads,saveUploads" @disabled(! $visionReady) class="cc-button cc-button-primary">{{ __('Add photos') }}</button>
        </form>
        <p wire:loading wire:target="uploads" role="status" class="text-sm text-gray-500">{{ __('Uploading...') }}</p>
    </section>

    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="cc-section-title">{{ __('Reference photos') }} <span class="text-base font-normal text-gray-500">({{ $photos->count() }}/20)</span></h2>
            <p class="text-sm text-gray-500">{{ __('Photos are processed in the background. This list updates automatically.') }}</p>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($photos as $photo)
                @php $stale = $photo->status === 'ready' && $photo->model !== $visionModel; @endphp
                <article wire:key="reference-photo-{{ $photo->id }}" class="cc-card overflow-hidden">
                    <img src="{{ route('items.photos.image', $photo) }}" alt="{{ $item->name }}" loading="lazy" class="aspect-[4/3] w-full bg-gray-100 object-contain">
                    <div class="space-y-3 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded px-2 py-1 text-xs font-semibold {{ $photo->status === 'ready' && ! $stale ? 'bg-green-100 text-green-800' : ($photo->status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900') }}">
                                {{ $stale ? __('Model changed: reindex this photo') : match ($photo->status) {
                                    'ready' => __('Ready to search'), 'processing' => __('Processing'), 'failed' => __('Needs attention'), default => __('Queued'),
                                } }}
                            </span>
                            <span class="text-xs text-gray-500">{{ $photo->width }} × {{ $photo->height }}</span>
                        </div>
                        @if ($photo->error_code)
                            <p class="text-sm text-red-700">{{ match ($photo->error_code) {
                                'quality' => __('This photo is blurry or too dark. Add a clearer photo.'),
                                'rate' => __('The minute limit was reached. Retry in a minute.'),
                                'disabled' => __('Photo search is not configured or enabled yet.'),
                                'queue', 'worker' => __('Processing did not finish. Retry in a moment.'),
                                default => __('Lambda could not process this photo. Check the connection and retry.'),
                            } }}</p>
                        @endif
                        <div class="cc-toolbar">
                            @if (! in_array($photo->status, ['pending', 'processing'], true))
                                <button type="button" wire:click="retry({{ $photo->id }})" wire:loading.attr="disabled" @disabled(! $visionReady) class="text-sm font-medium text-blue-600 hover:underline">{{ $photo->status === 'ready' ? __('Reindex') : __('Retry') }}</button>
                            @endif
                            <button type="button" wire:click="deletePhoto({{ $photo->id }})" wire:confirm="{{ __('Remove this reference photo?') }}" class="ml-auto text-sm font-medium text-red-600 hover:underline">{{ __('Remove') }}</button>
                        </div>
                    </div>
                </article>
            @empty
                <p class="cc-card col-span-full p-8 text-center text-sm text-gray-500">{{ __('No reference photos yet. Capture a photo or upload one to begin.') }}</p>
            @endforelse
        </div>
    </section>
</div>
