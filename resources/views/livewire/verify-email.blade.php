<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <div class="card">
            <div class="card-body">
                {{-- Header --}}
                <div class="text-center mb-6">
                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary/10 mb-4">
                        <span class="fa-solid fa-envelope-circle-check text-3xl text-primary"></span>
                    </div>
                    <h2 class="text-2xl font-bold mb-2">
                        {{ __('synauth::auth.verify_email.title') }}
                    </h2>
                    <p class="text-sm">
                        {{ __('synauth::auth.verify_email.subtitle') }}
                    </p>
                </div>

                @if ($successMessage)
                    <x-synapse::alert
                        type="success"
                        :message="$successMessage"
                        class="mb-4"
                    />
                @endif

                @if ($errorMessage)
                    <x-synapse::alert
                        type="danger"
                        :message="$errorMessage"
                        class="mb-4"
                    />
                @endif

                <div class="text-center space-y-4">
                    <p class="text-sm">
                        {{ __('synauth::auth.verify_email.instructions') }}
                    </p>

                    @if ($emailSent)
                        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
                            <p class="text-sm text-green-800 dark:text-green-200">
                                <span class="fa-solid fa-circle-check mr-2"></span>
                                {{ __('synauth::auth.verify_email.email_sent') }}
                            </p>
                        </div>
                    @endif

                    <div class="pt-4">
                        <p class="text-sm mb-3">
                            {{ __('synauth::auth.verify_email.didnt_receive') }}
                        </p>
                        <button
                            class="btn primary w-full"
                            type="button"
                            wire:click="resendVerificationEmail"
                            wire:loading.attr="disabled"
                        >
                            <span wire:loading.remove>
                                <span class="fa-solid fa-paper-plane"></span> {{ __('synauth::auth.verify_email.resend') }}
                            </span>
                            <span wire:loading>
                                <span class="fa-solid fa-spinner fa-spin"></span> {{ __('synauth::auth.verify_email.resending') }}
                            </span>
                        </button>
                    </div>

                    <div class="pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-sm">
                            <a
                                class="text-primary hover:underline"
                                href="{{ route(config('synapps.auth.routes.after_login', 'home.index')) }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-arrow-left mr-1"></span> {{ __('synauth::auth.verify_email.back_to_dashboard') }}
                            </a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
