<button {{ $attributes->merge(['type' => 'button', 'class' => 'cc-button cc-button-secondary focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
