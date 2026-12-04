@props(['active' => false])

<a @if($active) aria-current="page" @endif {{ $attributes->class(['cc-nav-link', 'cc-nav-link-active' => $active, 'cc-nav-link-idle' => ! $active]) }}>
    {{ $slot }}
</a>
