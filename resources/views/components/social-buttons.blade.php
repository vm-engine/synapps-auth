{{-- One "Continue with …" link per provider. A full page visit: the next stop is the provider's site. --}}
@if ($providers !== [])
    <div class="mt-4 space-y-2">
        <div class="mb-4 flex items-center gap-3 text-xs uppercase text-gray-500">
            <span class="h-px flex-1 bg-gray-200"></span>
            {{ __('synauth::social.divider') }}
            <span class="h-px flex-1 bg-gray-200"></span>
        </div>
        @foreach ($providers as $key => $provider)
            <a
                class="btn secondary w-full"
                href="{{ route('auth.social.redirect', $key) }}"
            >
                <span
                    class="ph {{ $key === 'bitbucket' ? 'ph-sign-in' : 'ph-' . $key . '-logo' }}"
                    aria-hidden="true"
                ></span>
                {{ __('synauth::social.continue_with', ['provider' => $provider['label']]) }}
            </a>
        @endforeach
    </div>
@endif
