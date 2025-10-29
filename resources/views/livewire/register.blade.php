<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <form wire:submit="register">
            <div class="card">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="text-center mb-6">
                        <h2 class="text-2xl font-bold mb-2">
                            Create Your Account
                        </h2>
                        <p class="text-sm">
                            Already have an account?
                            <a
                                class="text-primary hover:underline"
                                href="{{ route('auth.login') }}"
                                wire:navigate
                            >
                                Sign in here
                            </a>
                        </p>
                    </div>

                    @if ($errorMessage)
                        <x-synapse::alert
                            type="danger"
                            title="Registration Error"
                            :message="$errorMessage"
                            class="mb-4"
                        />
                    @endif

                    {{-- Name Field --}}
                    <div class="form-box required">
                        <label for="name">Full Name</label>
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
                                placeholder="Enter your full name"
                            />
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email Field --}}
                    <div class="form-box required">
                        <label for="email">Email Address</label>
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
                                placeholder="Enter your email"
                            />
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Field --}}
                    <div class="form-box required">
                        <label for="password">Password</label>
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
                        <p class="text-xs mt-1">
                            Must be at least 8 characters
                        </p>
                    </div>

                    {{-- Confirm Password Field --}}
                    <div class="form-box required">
                        <label for="password_confirmation">Confirm Password</label>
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
                                <span class="fa-solid fa-user-plus"></span> Create Account
                            </span>
                            <span wire:loading>
                                <span class="fa-solid fa-spinner fa-spin"></span> Creating Account...
                            </span>
                        </button>
                    </div>

                    {{-- Terms Notice --}}
                    <p class="text-xs text-center mt-4">
                        By creating an account, you agree to our
                        <a href="#" class="text-primary hover:underline">Terms of Service</a>
                        and
                        <a href="#" class="text-primary hover:underline">Privacy Policy</a>
                    </p>
                </div>
            </div>
        </form>
    </div>
</div>
