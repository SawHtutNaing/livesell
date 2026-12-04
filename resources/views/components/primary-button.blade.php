<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cc-button-primary']) }}>
    {{ $slot }}
</button>
