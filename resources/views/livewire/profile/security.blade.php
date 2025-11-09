<div class="container mx-auto px-4 py-8">
    <div class="mx-auto max-w-4xl">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ __('synauth::profile.security_page.heading') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ __('synauth::profile.security_page.description') }}</p>
        </div>

        {{-- Success/Error Messages --}}
        <x-synapse-toastr />

        {{-- Profile Navigation --}}
        @include('synauth::components.profile-nav', ['current' => 'security'])

        {{-- Password Change Section --}}
        <div class="card mb-6">
            <div class="card-body">
                <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::profile.password.heading') }}</h2>
                <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.password.description') }}</p>

                @if (session('password_otp_sent'))
                    <x-synapse-alert
                        class="mb-4"
                        type="success"
                        :message="session('password_otp_sent')"
                    />
                @endif

                <form wire:submit="updatePassword">
                    {{-- New Password --}}
                    <div class="form-box required mb-4">
                        <label for="newPassword">{{ __('synauth::profile.password.new_password') }}</label>
                        <input
                            class="form-input @error('newPassword') has-error @enderror"
                            id="newPassword"
                            type="password"
                            wire:model="newPassword"
                            placeholder="{{ __('synauth::profile.password.new_password_placeholder') }}"
                            required
                        />
                        @error('newPassword')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirm Password --}}
                    <div class="form-box required mb-4">
                        <label
                            for="newPassword_confirmation">{{ __('synauth::profile.password.confirm_password') }}</label>
                        <input
                            class="form-input @error('newPassword_confirmation') has-error @enderror"
                            id="newPassword_confirmation"
                            type="password"
                            wire:model="newPassword_confirmation"
                            placeholder="{{ __('synauth::profile.password.confirm_password_placeholder') }}"
                            required
                        />
                        @error('newPassword_confirmation')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- OTP Field --}}
                    <div class="form-box required mb-6">
                        <label for="passwordOtp">{{ __('synauth::profile.password.otp') }}</label>
                        <div class="flex gap-3">
                            <input
                                class="form-input @error('passwordOtp') has-error @enderror flex-1"
                                id="passwordOtp"
                                type="text"
                                wire:model="passwordOtp"
                                placeholder="{{ __('synauth::profile.password.otp_placeholder') }}"
                                maxlength="6"
                                required
                            />
                            <button
                                class="btn secondary whitespace-nowrap"
                                type="button"
                                wire:click="sendPasswordOtp"
                                wire:loading.attr="disabled"
                            >
                                <span
                                    wire:loading.remove
                                    wire:target="sendPasswordOtp"
                                >
                                    {{ __('synauth::profile.password.send_otp') }}
                                </span>
                                <span
                                    wire:loading
                                    wire:target="sendPasswordOtp"
                                >
                                    {{ __('synauth::profile.password.sending_otp') }}
                                </span>
                            </button>
                        </div>
                        <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.password.otp_help') }}</p>
                        @error('passwordOtp')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Submit Button --}}
                    <div class="flex items-center justify-between border-t pt-6">
                        <div>
                            @error('password')
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button
                            class="btn primary"
                            type="submit"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="updatePassword"
                            >
                                {{ __('synauth::profile.password.update') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="updatePassword"
                            >
                                {{ __('synauth::profile.password.updating') }}
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if (config('synapps.auth.features.two_factor'))
            {{-- Two-Factor Authentication Section --}}
            <div class="card">
                <div class="card-body">
                    <h2 class="mb-2 text-xl font-semibold">{{ __('synauth::profile.2fa.heading') }}</h2>
                    <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.2fa.description') }}</p>

                    <div class="flex items-center justify-between rounded-lg bg-gray-50 p-4">
                        <div>
                            <p class="font-medium text-gray-900">{{ __('synauth::profile.2fa.status') }}</p>
                            <p class="mt-1 text-sm text-gray-600">
                                @if ($twoFactorRequired)
                                    <span
                                        class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800"
                                    >
                                        {{ __('synauth::profile.2fa.required') }}
                                    </span>
                                @elseif ($twoFactorEnabled)
                                    <span
                                        class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800"
                                    >
                                        {{ __('synauth::profile.2fa.enabled') }}
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800"
                                    >
                                        {{ __('synauth::profile.2fa.disabled') }}
                                    </span>
                                @endif
                            </p>
                        </div>

                        <div>
                            @if ($twoFactorEnabled || is_dev())
                                @if (!$twoFactorRequired)
                                    <button
                                        class="btn danger"
                                        type="button"
                                        wire:click="showDisable2faModal"
                                    >
                                        {{ __('synauth::profile.2fa.disable') }}
                                    </button>
                                @else
                                    <p class="text-sm italic text-gray-500">
                                        {{ __('synauth::profile.2fa.disable_dev_warning') }}</p>
                                @endif
                            @else
                                <button
                                    class="btn primary"
                                    type="button"
                                    wire:click="showEnable2faModal"
                                >
                                    {{ __('synauth::profile.2fa.enable') }}
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Enable 2FA Modal --}}
    <x-synapse-modal name="enable-2fa">
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.2fa.enable_title') }}</h3>
            <p class="mb-6 text-sm text-gray-600">{{ __('synauth::profile.2fa.enable_description') }}</p>

            @if (session('2fa_otp_sent'))
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="session('2fa_otp_sent')"
                />
            @endif

            <form wire:submit="enable2fa">
                <div class="form-box required mb-6">
                    <label for="twoFactorOtp">{{ __('synauth::profile.2fa.otp') }}</label>
                    <div class="flex gap-3">
                        <input
                            class="form-input @error('twoFactorOtp') has-error @enderror flex-1"
                            id="twoFactorOtp"
                            type="text"
                            wire:model="twoFactorOtp"
                            placeholder="{{ __('synauth::profile.2fa.otp_placeholder') }}"
                            maxlength="6"
                            required
                        />
                        <button
                            class="btn secondary whitespace-nowrap"
                            type="button"
                            wire:click="send2faOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.2fa.send_otp') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.loading') }}
                            </span>
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.2fa.otp_help') }}</p>
                    @error('twoFactorOtp')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-enable-2fa')"
                        wire:click="cancel2faModal"
                    >
                        {{ __('synauth::profile.2fa.cancel') }}
                    </button>
                    <button
                        class="btn primary"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="enable2fa"
                        >
                            {{ __('synauth::profile.2fa.verify') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="enable2fa"
                        >
                            {{ __('synauth::profile.2fa.enabling') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </x-synapse-modal>

    {{-- Disable 2FA Modal --}}
    <x-synapse-modal name="disable-2fa">
        <div class="p-6">
            <h3 class="mb-2 text-lg font-semibold">{{ __('synauth::profile.2fa.disable_title') }}</h3>
            <p class="mb-2 text-sm text-gray-600">{{ __('synauth::profile.2fa.disable_description') }}</p>
            <p class="mb-6 text-sm text-yellow-600">
                <strong>{{ __('synauth::profile.2fa.disable_warning') }}</strong>
            </p>

            @if (session('2fa_otp_sent'))
                <x-synapse-alert
                    class="mb-4"
                    type="success"
                    :message="session('2fa_otp_sent')"
                />
            @endif

            <form wire:submit="disable2fa">
                <div class="form-box required mb-6">
                    <label for="twoFactorOtp">{{ __('synauth::profile.2fa.otp') }}</label>
                    <div class="flex gap-3">
                        <input
                            class="form-input @error('twoFactorOtp') has-error @enderror flex-1"
                            id="twoFactorOtp"
                            type="text"
                            wire:model="twoFactorOtp"
                            placeholder="{{ __('synauth::profile.2fa.otp_placeholder') }}"
                            maxlength="6"
                            required
                        />
                        <button
                            class="btn secondary whitespace-nowrap"
                            type="button"
                            wire:click="send2faOtp"
                            wire:loading.attr="disabled"
                        >
                            <span
                                wire:loading.remove
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.2fa.send_otp') }}
                            </span>
                            <span
                                wire:loading
                                wire:target="send2faOtp"
                            >
                                {{ __('synauth::profile.loading') }}
                            </span>
                        </button>
                    </div>
                    <p class="mt-1 text-sm text-gray-500">{{ __('synauth::profile.2fa.otp_help') }}</p>
                    @error('twoFactorOtp')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <button
                        class="btn secondary"
                        type="button"
                        @click="$dispatch('close-modal-disable-2fa')"
                        wire:click="cancel2faModal"
                    >
                        {{ __('synauth::profile.2fa.cancel') }}
                    </button>
                    <button
                        class="btn danger"
                        type="submit"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="disable2fa"
                        >
                            {{ __('synauth::profile.2fa.verify_disable') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="disable2fa"
                        >
                            {{ __('synauth::profile.2fa.disabling') }}
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </x-synapse-modal>
</div>
