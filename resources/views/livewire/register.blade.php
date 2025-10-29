<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <form wire:submit="register">
            <div class="card">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="text-center mb-6">
                        <h2 class="text-2xl font-bold mb-2">
                            {{ __('synauth::auth.register.title') }}
                        </h2>
                        <p class="text-sm">
                            {{ __('synauth::auth.register.subtitle') }}
                            <a
                                class="text-primary hover:underline"
                                href="{{ route('auth.login') }}"
                                wire:navigate
                            >
                                {{ __('synauth::auth.register.login_link') }}
                            </a>
                        </p>
                    </div>

                    @if ($errorMessage)
                        <x-synapse::alert
                            type="danger"
                            :title="__('synauth::auth.register.error_title')"
                            :message="$errorMessage"
                            class="mb-4"
                        />
                    @endif

                    {{-- Name Field --}}
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::auth.register.name') }}</label>
                        <div class="input-group">
                            <span class="input-group-item left">
                                <span class="fa-solid fa-user"></span>
                            </span>
                            <input
                                class="form-input pl-[62px]! @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                wire:model="name"
                                autocomplete="name"
                                required
                                placeholder="{{ __('synauth::auth.register.name_placeholder') }}"
                            />
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email Field --}}
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::auth.register.email') }}</label>
                        <div class="input-group">
                            <span class="input-group-item left">
                                <span class="fa-solid fa-envelope"></span>
                            </span>
                            <input
                                class="form-input pl-[62px]! @error('email') has-error @enderror"
                                id="email"
                                name="email"
                                type="email"
                                wire:model="email"
                                autocomplete="email"
                                required
                                placeholder="{{ __('synauth::auth.register.email_placeholder') }}"
                            />
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Field --}}
                    <div class="form-box required">
                        <label for="password">
                            {{ __('synauth::auth.register.password') }}
                            <span class="has-tooltip group inline-block ml-1 cursor-help">
                                <span class="fa-solid fa-circle-info text-primary"></span>
                                <span class="tooltip w-64">
                                    <strong class="block mb-1">{{ __('synauth::auth.register.password_requirements') }}</strong>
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
                            @class([
                                'has-error' => $errors->has('password'),
                            ])
                            wire:model="password"
                            autocomplete="new-password"
                        ></x-synapse-password>
                        @error('password')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Confirm Password Field --}}
                    <div class="form-box required">
                        <label for="password_confirmation">{{ __('synauth::auth.register.password_confirmation') }}</label>
                        <x-synapse-password
                            class="@error('password_confirmation') has-error @enderror"
                            id="password_confirmation"
                            name="password_confirmation"
                            @class([
                                'has-error' => $errors->has('password_confirmation'),
                            ])
                            wire:model="password_confirmation"
                            autocomplete="new-password"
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
                                <span class="fa-solid fa-user-plus"></span> {{ __('synauth::auth.register.submit') }}
                            </span>
                            <span wire:loading>
                                <span class="fa-solid fa-spinner fa-spin"></span> {{ __('synauth::auth.register.submitting') }}
                            </span>
                        </button>
                    </div>

                    {{-- Terms Notice --}}
                    <p class="text-xs text-center mt-4">
                        {{ __('synauth::auth.register.terms_notice') }}
                        <a href="#" class="text-primary hover:underline">{{ __('synauth::auth.register.terms_link') }}</a>
                        and
                        <a href="#" class="text-primary hover:underline">{{ __('synauth::auth.register.privacy_link') }}</a>
                    </p>

                    {{-- Email Verification Link --}}
                    @if (config('synapps.auth.features.email_verification', false))
                        <div class="text-center mt-4">
                            <a
                                class="text-sm text-primary hover:underline"
                                href="{{ route('auth.verification.notice') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-envelope-circle-check mr-1"></span>
                                {{ __('synauth::auth.register.already_registered') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>
</div>
