{{-- English / မြန်မာ switch (saved on the user's account) --}}
<div class="inline-flex rounded-full bg-gray-100 p-0.5 text-xs font-semibold ring-1 ring-inset ring-gray-200" role="group" aria-label="Language">
    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
        @if (app()->getLocale() === $code)
            <span class="rounded-full bg-white px-3 py-1 text-indigo-700 shadow-sm" aria-current="true">{{ $code === 'en' ? 'EN' : $name }}</span>
        @else
            <a href="{{ route('locale.switch', $code) }}" class="rounded-full px-3 py-1 text-gray-600 hover:text-gray-900" lang="{{ $code }}">{{ $code === 'en' ? 'EN' : $name }}</a>
        @endif
    @endforeach
</div>
