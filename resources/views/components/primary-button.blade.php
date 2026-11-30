<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cc-button cc-button-primary focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
