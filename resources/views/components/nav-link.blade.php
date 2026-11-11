@props(['active'])

@php
// Sidebar item in Material style: the open page is highlighted in the primary colour
$classes = ($active ?? false)
            ? 'flex items-center rounded text-sm leading-5 bg-indigo-50 text-indigo-700 [&_svg]:text-indigo-600 focus:outline-none transition duration-150 ease-in-out'
            : 'flex items-center rounded text-sm leading-5 text-gray-700 hover:bg-gray-100 hover:text-gray-900 [&_svg]:text-gray-500 focus:outline-none focus:bg-gray-100 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
