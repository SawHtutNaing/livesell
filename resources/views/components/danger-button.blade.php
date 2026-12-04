<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cc-button-danger']) }}>
    {{ $slot }}
</button>
