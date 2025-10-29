<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <form wire:submit="sendResetLink">
            <div class="card">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="text-center mb-6">
                        <h2 class="text-2xl font-bold mb-2">
                            {{ __('synauth::auth.password_reset.request_title') }}
                        </h2>
                        <p class="text-sm">
                            {{ __('synauth::auth.password_reset.request_subtitle') }}
                        </p>
                    </div>

                    {{-- Success Message --}}
                    @if ($successMessage)
                        <x-synapse-alert
                            class="mb-4"
                            type="success"
                            :title="__('synauth::auth.password_reset.success_title')"
                        >
                            {{ $successMessage }}
                        </x-synapse-alert>
                    @endif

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

                    {{-- Email Input --}}
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::auth.password_reset.email') }}</label>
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
                                placeholder="{{ __('synauth::auth.password_reset.email_placeholder') }}"
                            />
                        </div>
                        @error('email')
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
                                <span class="fa-solid fa-paper-plane"></span>
                                {{ __('synauth::auth.password_reset.send_link') }}
                            </span>
                            <span wire:loading>
                                <span class="fa-solid fa-spinner fa-spin"></span>
                                {{ __('synauth::auth.password_reset.sending') }}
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
    </div>
</div>
