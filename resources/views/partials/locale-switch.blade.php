{{-- English / မြန်မာ switch (saved on the user's account) --}}
@php $onDark = $onDark ?? false; @endphp
<div class="inline-flex rounded-lg p-0.5 text-xs font-medium ring-1 ring-inset {{ $onDark ? 'bg-white/10 ring-white/30' : 'bg-gray-100 ring-gray-200' }}" role="group" aria-label="Language">
    @foreach (\App\Http\Middleware\SetLocale::LOCALES as $code => $name)
        @if (app()->getLocale() === $code)
            <span class="rounded-lg bg-white px-3 py-1.5 text-blue-700 shadow-sm" aria-current="true">{{ $code === 'en' ? 'EN' : $name }}</span>
        @else
            <a href="{{ route('locale.switch', $code) }}" class="rounded-lg px-3 py-1.5 {{ $onDark ? 'text-white/90 hover:text-white' : 'text-gray-600 hover:text-gray-900' }}" lang="{{ $code }}">{{ $code === 'en' ? 'EN' : $name }}</a>
        @endif
    @endforeach
</div>
