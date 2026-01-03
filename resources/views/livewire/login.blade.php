<div class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        @if (!$requires2FA)
            <form wire:submit="login">
                <div class="card">
                    <div class="card-body">
                        {{-- Standard Login Form --}}
                        <div class="mb-6 text-center">
                            <h2 class="mb-2 text-2xl font-bold">
                                {{ __('synauth::auth.login.title') }}
                            </h2>
                            <p class="text-sm">
                                @if (config('synapps.auth.features.registration', true))
                                    {!! __('synauth::auth.login.subtitle_with_register', [
                                        'register' =>
                                            '<a class="text-primary hover:underline" href="' .
                                            route('auth.register') .
                                            '" wire:navigate>' .
                                            __('synauth::auth.login.register_link') .
                                            '</a>',
                                    ]) !!}
                                @else
                                    {{ __('synauth::auth.login.subtitle') }}
                                @endif
                            </p>
                        </div>

                        @session('success')
                            <x-synapse-alert
                                class="mb-4"
                                type="success"
                                :title="__('synauth::auth.messages.registration_success')"
                            >
                                {{ session('success') }}
                            </x-synapse-alert>
                        @endsession

                        @if ($errorMessage)
                            <x-synapse-alert
                                class="mb-4"
                                type="danger"
                                :title="__('synauth::auth.login.error_title')"
                            >
                                {{ $errorMessage }}
                                @if ($attemptsRemaining !== null)
                                    <div class="mt-2 text-sm">
                                        {{ __('synauth::auth.login.attempts_remaining', ['count' => $attemptsRemaining]) }}
                                    </div>
                                @endif
                            </x-synapse-alert>
                        @endif

                        @php
                            $loginMode = config('synapps.auth.login_credential', 'email');
                            $credentialLabel = __('synauth::auth.login.credential_' . $loginMode);
                            $credentialPlaceholder = __('synauth::auth.login.credential_placeholder_' . $loginMode);
                            $credentialIcon = $loginMode === 'email' ? 'fa-envelope' : 'fa-user';
                            $inputType = $loginMode === 'email' ? 'email' : 'text';
                        @endphp

                        <div class="form-box required">
                            <label for="credential">{{ $credentialLabel }}</label>
                            <div class="input-group">
                                <span class="input-group-item left">
                                    <span class="fa-solid {{ $credentialIcon }}"></span>
                                </span>
                                <input
                                    class="form-input pl-[62px]! @error('credential') has-error @enderror"
                                    id="credential"
                                    name="credential"
                                    type="{{ $inputType }}"
                                    wire:model="credential"
                                    autocomplete="{{ $loginMode === 'email' ? 'email' : 'username' }}"
                                    required
                                    placeholder="{{ $credentialPlaceholder }}"
                                />
                            </div>
                            @error('credential')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-box required">
                            <label for="password">{{ __('synauth::auth.login.password') }}</label>
                            <x-synapse-password
                                class="@error('password') has-error @enderror"
                                id="password"
                                name="password"
                                @class([
                                    'has-error' => $errors->has('password'),
                                ])
                                wire:model="password"
                            ></x-synapse-password>
                            @error('password')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- reCAPTCHA Widget --}}
                        <x-synauth-recaptcha-widget page="login" />

                        <div class="form-box">
                            <label
                                class="flex cursor-pointer items-center"
                                for="remember"
                            >
                                <input
                                    class="form-checkbox"
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    wire:model="remember"
                                />
                                <span class="ml-2">{{ __('synauth::auth.login.remember_me') }}</span>
                            </label>
                        </div>

                        <div class="form-box">
                            <button
                                class="btn primary w-full"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove><span class="fa-solid fa-right-to-bracket"></span>
                                    {{ __('synauth::auth.login.submit') }}</span>
                                <span wire:loading><span class="fa-solid fa-spinner fa-spin"></span>
                                    {{ __('synauth::auth.login.submitting') }}</span>
                            </button>
                        </div>

                        <div class="mt-4 space-y-2 text-center">
                            @if (config('synapps.auth.features.password_reset', true))
                                <div>
                                    <a
                                        class="text-primary text-sm hover:underline"
                                        href="{{ route('auth.password.request') }}"
                                        wire:navigate
                                    >
                                        {{ __('synauth::auth.login.forgot_password') }}
                                    </a>
                                </div>
                            @endif

                            @if (config('synapps.auth.features.email_verification', false))
                                <div>
                                    <a
                                        class="text-primary text-sm hover:underline"
                                        href="{{ route('auth.verification.notice') }}"
                                        wire:navigate
                                    >
                                        <span class="fa-solid fa-envelope-circle-check mr-1"></span>
                                        {{ __('synauth::auth.login.resend_verification') }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        @else
            <div class="card">
                <div class="card-body">
                    {{-- 2FA Verification Form --}}
                    <div class="mb-6 text-center">
                        <h2 class="mb-2 text-2xl font-bold">
                            {{ __('synauth::auth.2fa.title') }}
                        </h2>
                        <p class="text-sm">
                            @if ($showBackupCodeInput)
                                {{ __('synauth::auth.2fa.backup_code_description') }}
                            @elseif ($twoFactorMethod === 'totp')
                                {{ __('synauth::auth.2fa.totp_description') }}
                            @else
                                {{ __('synauth::auth.2fa.email_description') }}
                            @endif
                        </p>
                    </div>

                    <form wire:submit="verify2FA">
                        @if ($errorMessage)
                            <x-synapse-alert
                                class="mb-4"
                                type="danger"
                                :title="__('synauth::auth.2fa.error_title')"
                                :message="$errorMessage"
                            />
                        @endif

                        @if ($resendMessage)
                            <x-synapse-alert
                                class="mb-4"
                                type="success"
                                :message="$resendMessage"
                            />
                        @endif

                        <div class="form-box required">
                            <label for="twoFactorCode">
                                @if ($showBackupCodeInput)
                                    {{ __('synauth::auth.2fa.backup_code') }}
                                @else
                                    {{ __('synauth::auth.2fa.code') }}
                                @endif
                            </label>
                            <input
                                class="form-input @error('twoFactorCode') has-error @enderror text-center text-2xl font-bold tracking-widest"
                                id="twoFactorCode"
                                name="twoFactorCode"
                                type="text"
                                wire:model="twoFactorCode"
                                @if ($showBackupCodeInput)
                                    placeholder="{{ __('synauth::auth.2fa.backup_code_placeholder') }}"
                                @else
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    maxlength="6"
                                    placeholder="{{ __('synauth::auth.2fa.code_placeholder') }}"
                                @endif
                                required
                                autofocus
                            />
                            @error('twoFactorCode')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-box flex gap-3">
                            <button
                                class="btn secondary flex-1"
                                type="button"
                                wire:click="cancel2FA"
                            >
                                <span class="fa-solid fa-times"></span> {{ __('synauth::auth.2fa.cancel') }}
                            </button>
                            <button
                                class="btn primary flex-1"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove><span class="fa-solid fa-check"></span>
                                    {{ __('synauth::auth.2fa.verify') }}</span>
                                <span wire:loading><span class="fa-solid fa-spinner fa-spin"></span>
                                    {{ __('synauth::auth.2fa.verifying') }}</span>
                            </button>
                        </div>

                        <div class="mt-4 space-y-2 text-center">
                            {{-- Toggle backup code input (show for TOTP users) --}}
                            @if ($twoFactorMethod === 'totp')
                                <div>
                                    <button
                                        class="text-primary text-sm hover:underline"
                                        type="button"
                                        wire:click="toggleBackupCodeInput"
                                    >
                                        @if ($showBackupCodeInput)
                                            <span class="fa-solid fa-mobile-screen mr-1"></span>
                                            {{ __('synauth::auth.2fa.use_app_code') }}
                                        @else
                                            <span class="fa-solid fa-key mr-1"></span>
                                            {{ __('synauth::auth.2fa.use_backup_code') }}
                                        @endif
                                    </button>
                                </div>
                            @endif

                            {{-- Resend OTP (only for email OTP) --}}
                            @if ($twoFactorMethod === 'email' && !$showBackupCodeInput)
                                <div>
                                    <button
                                        class="text-primary text-sm hover:underline"
                                        type="button"
                                        wire:click="resendOtp"
                                        wire:loading.attr="disabled"
                                    >
                                        <span
                                            wire:loading.remove
                                            wire:target="resendOtp"
                                        >
                                            <span class="fa-solid fa-envelope mr-1"></span>
                                            {{ __('synauth::auth.2fa.resend_code') }}
                                        </span>
                                        <span
                                            wire:loading
                                            wire:target="resendOtp"
                                        >
                                            <span class="fa-solid fa-spinner fa-spin mr-1"></span>
                                            {{ __('synauth::auth.2fa.sending') }}
                                        </span>
                                    </button>
                                </div>
                            @endif

                            {{-- Backup code toggle for email OTP users --}}
                            @if ($twoFactorMethod === 'email')
                                <div>
                                    <button
                                        class="text-primary text-sm hover:underline"
                                        type="button"
                                        wire:click="toggleBackupCodeInput"
                                    >
                                        @if ($showBackupCodeInput)
                                            <span class="fa-solid fa-envelope mr-1"></span>
                                            {{ __('synauth::auth.2fa.use_email_code') }}
                                        @else
                                            <span class="fa-solid fa-key mr-1"></span>
                                            {{ __('synauth::auth.2fa.use_backup_code') }}
                                        @endif
                                    </button>
                                </div>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
</div>
</div>
