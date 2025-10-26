<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        @if (!$requires2FA)
            <form wire:submit="login">
                <div class="card">
                    <div class="card-body">
                        {{-- Standard Login Form --}}
                        <div class="text-center mb-6">
                            <h2 class="text-2xl font-bold mb-2">
                                Sign In to Synapse
                            </h2>
                            <p class="text-sm">
                                Enter your email and password to sign in
                                @if (config('synapps.auth.features.registration', true))
                                    or <a
                                        class="text-primary hover:underline"
                                        href="{{ route('auth.register') }}"
                                        wire:navigate
                                    >create a new account</a>
                                @endif
                            </p>
                        </div>

                        @if ($errorMessage)
                            <x-synapse::alert
                                type="danger"
                                title="Authentication Error"
                                class="mb-4"
                            >
                                {{ $errorMessage }}
                                @if ($attemptsRemaining !== null)
                                    <div class="mt-2 text-sm">
                                        <strong>{{ $attemptsRemaining }}</strong> attempt(s) remaining before account lockout.
                                    </div>
                                @endif
                            </x-synapse::alert>
                        @endif

                        <div class="form-box required">
                            <label for="email">Email</label>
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
                            ></x-synapse-password>
                            @error('password')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-box">
                            <label
                                class="flex items-center cursor-pointer"
                                for="remember"
                            >
                                <input
                                    class="form-checkbox"
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    wire:model="remember"
                                />
                                <span class="ml-2">Keep me signed in</span>
                            </label>
                        </div>

                        <div class="form-box">
                            <button
                                class="btn primary w-full"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove><span class="fa-solid fa-right-to-bracket"></span> Sign
                                    In</span>
                                <span wire:loading><span class="fa-solid fa-spinner fa-spin"></span> Signing
                                    In...</span>
                            </button>
                        </div>

                        @if (config('synapps.auth.features.password_reset', true))
                            <div class="text-center mt-4">
                                <a
                                    class="text-sm text-primary hover:underline"
                                    href="{{ route('auth.password.request') }}"
                                    wire:navigate
                                >
                                    Forgot Password?
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </form>
        @else
            <div class="card">
                <div class="card-body">
                    {{-- 2FA Verification Form --}}
                    <div class="text-center mb-6">
                        <h2 class="text-2xl font-bold mb-2">
                            Two-Factor Authentication
                        </h2>
                        <p class="text-sm">
                            Enter the 6-digit verification code sent to your email
                        </p>
                    </div>

                    <form wire:submit="verify2FA">
                        @if ($errorMessage)
                            <x-synapse::alert
                                type="danger"
                                title="Verification Error"
                                :message="$errorMessage"
                                class="mb-4"
                            />
                        @endif

                        <div class="form-box required">
                            <label for="twoFactorCode">Verification Code</label>
                            <input
                                class="form-input text-center text-2xl font-bold tracking-widest @error('twoFactorCode') has-error @enderror"
                                id="twoFactorCode"
                                name="twoFactorCode"
                                type="text"
                                wire:model="twoFactorCode"
                                inputmode="numeric"
                                pattern="[0-9]{6}"
                                maxlength="6"
                                required
                                autofocus
                                placeholder="000000"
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
                                <span class="fa-solid fa-times"></span> Cancel
                            </button>
                            <button
                                class="btn primary flex-1"
                                type="submit"
                                wire:loading.attr="disabled"
                            >
                                <span wire:loading.remove><span class="fa-solid fa-check"></span> Verify</span>
                                <span wire:loading><span class="fa-solid fa-spinner fa-spin"></span> Verifying...</span>
                            </button>
                        </div>
                    </form>
        @endif
    </div>
</div>
</div>
</div>
