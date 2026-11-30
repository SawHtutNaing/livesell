@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex min-h-11 items-center rounded-md text-sm font-medium leading-5 bg-green-50 text-green-800 [&_svg]:text-green-600 focus:outline-none transition duration-150 ease-in-out'
            : 'flex min-h-11 items-center rounded-md text-sm font-medium leading-5 text-gray-600 hover:bg-gray-100 hover:text-gray-900 [&_svg]:text-gray-500 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes, 'aria-current' => ($active ?? false) ? 'page' : null]) }}>
    {{ $slot }}
</a>
