<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        @if ($tokenValid)
            <form wire:submit="resetPassword">
                <div class="card">
                    <div class="card-body">
                        {{-- Header --}}
                        <div class="text-center mb-6">
                            <h2 class="text-2xl font-bold mb-2">
                                {{ __('synauth::auth.password_reset.reset_title') }}
                            </h2>
                            <p class="text-sm">
                                {{ __('synauth::auth.password_reset.reset_subtitle') }}
                            </p>
                        </div>

                        {{-- Error Message --}}
                        @if ($errorMessage)
                            <x-synapse-alert
                                class="mb-4"
                                type="danger"
                                :title="__('synauth::auth.password_reset.error_title')"
                            >
                                {{ $errorMessage }}
                            </x-synapse-alert>
                        @endif

                        {{-- Email (Read-only) --}}
                        <div class="form-box">
                            <label for="email">{{ __('synauth::auth.password_reset.email') }}</label>
                            <div class="input-group">
                                <span class="input-group-item left">
                                    <span class="fa-solid fa-envelope"></span>
                                </span>
                                <input
                                    class="form-input pl-[62px]! bg-gray-50 dark:bg-gray-700"
                                    id="email"
                                    name="email"
                                    type="email"
                                    wire:model="email"
                                    readonly
                                />
                            </div>
                        </div>

                        {{-- New Password --}}
                        <div class="form-box required">
                            <label for="password">
                                {{ __('synauth::auth.password_reset.new_password') }}
                                <span class="has-tooltip group inline-block ml-1 cursor-help">
                                    <span class="fa-solid fa-circle-info text-primary"></span>
                                    <span class="tooltip w-64">
                                        <strong
                                            class="block mb-1">{{ __('synauth::auth.register.password_requirements') }}</strong>
                                        <ul class="space-y-0.5 list-disc list-inside text-xs">
                                            <li>{{ __('synauth::auth.register.password_min_length') }}</li>
                                            <li>{{ __('synauth::auth.register.password_uppercase') }}</li>
                                            <li>{{ __('synauth::auth.register.password_lowercase') }}</li>
                                            <li>{{ __('synauth::auth.register.password_number') }}</li>
                                            <li>{{ __('synauth::auth.register.password_symbol') }}</li>
                                        </ul>
                                    </span>
                                </span>
                            </label>
                            <x-synapse-password
                                class="@error('password') has-error @enderror"
                                id="password"
                                name="password"
                                wire:model="password"
                            ></x-synapse-password>
                            @error('password')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Confirm Password --}}
                        <div class="form-box required">
                            <label
                                for="password_confirmation">{{ __('synauth::auth.password_reset.confirm_password') }}</label>
                            <x-synapse-password
                                class="@error('password_confirmation') has-error @enderror"
                                id="password_confirmation"
                                name="password_confirmation"
                                wire:model="password_confirmation"
                            ></x-synapse-password>
                            @error('password_confirmation')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Submit Button --}}
                        <div class="form-box">
                            <button
                                class="btn primary w-full"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove>
                                    <span class="fa-solid fa-key"></span>
                                    {{ __('synauth::auth.password_reset.reset_password') }}
                                </span>
                                <span wire:loading>
                                    <span class="fa-solid fa-spinner fa-spin"></span>
                                    {{ __('synauth::auth.password_reset.resetting') }}
                                </span>
                            </button>
                        </div>

                        {{-- Back to Login --}}
                        <div class="text-center mt-4">
                            <a
                                class="text-sm text-primary hover:underline"
                                href="{{ route('auth.login') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-arrow-left mr-1"></span>
                                {{ __('synauth::auth.password_reset.back_to_login') }}
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        @else
            {{-- Invalid Token Message --}}
            <div class="card">
                <div class="card-body">
                    <div class="text-center mb-6">
                        <div class="mb-4">
                            <span class="fa-solid fa-triangle-exclamation text-6xl text-danger"></span>
                        </div>
                        <h2 class="text-2xl font-bold mb-2">
                            {{ __('synauth::auth.password_reset.invalid_token_title') }}
                        </h2>
                        <p class="text-sm mb-6">
                            {{ __('synauth::auth.password_reset.invalid_token_message') }}
                        </p>

                        <div class="flex gap-3 justify-center">
                            <a
                                class="btn secondary"
                                href="{{ route('auth.login') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-arrow-left"></span>
                                {{ __('synauth::auth.password_reset.back_to_login') }}
                            </a>
                            <a
                                class="btn primary"
                                href="{{ route('auth.password.request') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-paper-plane"></span>
                                {{ __('synauth::auth.password_reset.request_new_link') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
