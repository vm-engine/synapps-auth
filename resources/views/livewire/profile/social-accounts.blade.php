<div>
    {{-- The passkey card already brings the dialog when it is on the same page --}}
    @unless (config('synapps.auth.features.passkeys', false))
        <x-synapse-confirm-dialog />
    @endunless

    <div class="card mt-6">
        <div class="card-body">
            <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::social.profile.heading') }}</h2>
            <p class="mb-6 text-sm text-gray-600">{{ __('synauth::social.profile.description') }}</p>

            <div class="mb-4">
                <label
                    class="form-label"
                    for="social-password"
                >{{ __('synauth::social.profile.password') }}</label>
                <input
                    class="form-input @error('password') has-error @enderror"
                    id="social-password"
                    type="password"
                    wire:model="password"
                    autocomplete="current-password"
                >
                @error('password')
                    <p class="form-error-message">{{ $message }}</p>
                @enderror
                <p class="form-help">{{ __('synauth::social.profile.password_hint') }}</p>
            </div>

            <div class="space-y-3">
                @foreach ($this->providers as $key => $provider)
                    <div
                        class="syn-status-row flex-wrap gap-3"
                        wire:key="social-{{ $key }}"
                    >
                        <div>
                            <p class="font-medium text-gray-900">{{ $provider['label'] }}</p>
                            <p class="text-sm text-gray-600">
                                {{ $provider['account']
                                    ? __('synauth::social.profile.connected', ['date' => $provider['account']->created_at->toFormattedDateString()])
                                    : __('synauth::social.profile.not_connected') }}
                            </p>
                        </div>
                        @if ($provider['account'])
                            <x-synapse-confirm-button
                                method="disconnect"
                                :token="$provider['account']->delete_token"
                                :label="__('synauth::social.profile.disconnect')"
                                :title="__('synauth::social.profile.disconnect_title', ['provider' => $provider['label']])"
                                :message="__('synauth::social.profile.disconnect_message')"
                                :component="$this->getId()"
                                :labelled="true"
                            />
                        @else
                            <button
                                class="btn secondary"
                                type="button"
                                wire:click="connect('{{ $key }}')"
                            >{{ __('synauth::social.profile.connect') }}</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
