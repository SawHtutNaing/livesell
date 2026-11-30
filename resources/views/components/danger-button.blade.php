<button {{ $attributes->merge(['type' => 'submit', 'class' => 'cc-button cc-button-danger focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
