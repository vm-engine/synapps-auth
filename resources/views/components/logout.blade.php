<form method="POST" action="{{ backend_route('auth.logout') }}">
    @csrf
    <button
        type="submit"
        {{ $attributes->merge(['class' => 'text-gray-700 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white']) }}
    >
        {{ $slot }}
    </button>
</form>
