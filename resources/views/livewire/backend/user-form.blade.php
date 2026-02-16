<div
    class="relative overflow-y-auto"
    x-data="{ pageName: '{{ $isEditMode ? __('synauth::users.edit_user') : __('synauth::users.create_user') }}', isHome: false }"
>
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Dev User Warning -->
    @if ($isDevUser)
        <div class="border-warning/20 bg-warning/5 mb-6 rounded-lg border p-4">
            <div class="flex gap-3">
                <div class="bg-warning/10 flex h-9 w-9 items-center justify-center rounded-full">
                    <span class="fa-solid fa-crown text-warning"></span>
                </div>
                <div class="flex-1">
                    <h5 class="mb-2 font-medium text-gray-800 dark:text-white/90">
                        {{ __('synauth::users.info.dev_user_warning_title') }}
                    </h5>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('synauth::users.info.dev_user_warning_message') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="mb-16 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <!-- Left Column: User Information -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::users.form.user_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::users.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::users.form.name_placeholder') }}"
                                wire:model="name"
                                @if ($isDevUser) disabled @endif
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::users.form.email') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('email') has-error @enderror"
                                id="email"
                                name="email"
                                type="email"
                                placeholder="{{ __('synauth::users.form.email_placeholder') }}"
                                wire:model="email"
                                @if ($isDevUser) disabled @endif
                            >
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username (Conditional) -->
                    @php
                        $loginMode = config('synapps.auth.login_credential', 'email');
                        $usernameRequired = in_array($loginMode, ['username', 'both']);
                        $minLength = config('synapps.auth.username.min_length', 3);
                        $maxLength = config('synapps.auth.username.max_length', 20);
                    @endphp

                    @if ($usernameRequired)
                        <div class="form-box {{ $loginMode === 'username' ? 'required' : '' }}">
                            <label for="username">{{ __('synauth::users.form.username') }}</label>
                            <div class="input-group">
                                <input
                                    class="form-input @error('username') has-error @enderror"
                                    id="username"
                                    name="username"
                                    type="text"
                                    placeholder="{{ __('synauth::users.form.username_placeholder') }}"
                                    wire:model="username"
                                    @if ($isDevUser) disabled @endif
                                >
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::users.form.username_help', ['min' => $minLength, 'max' => $maxLength]) }}
                            </p>
                            @error('username')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <!-- Password -->
                    <div class="form-box {{ !$isEditMode ? 'required' : '' }}">
                        <label for="password">
                            {{ __('synauth::users.form.password') }}
                            @if ($isEditMode)
                                <span
                                    class="text-xs text-gray-500 dark:text-gray-400">{{ __('synauth::users.form.password_optional') }}</span>
                            @endif
                        </label>
                        <x-synapse-password
                            class="@error('password') has-error @enderror"
                            id="password"
                            name="password"
                            placeholder="{{ __('synauth::users.form.password_placeholder') }}"
                            wire:model="password"
                            @class([
                                'has-error' => $errors->has('form.protected'),
                            ])
                        />
                        @error('password')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.password_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Password Confirmation -->
                    <div class="form-box {{ !$isEditMode ? 'required' : '' }}">
                        <label
                            for="password_confirmation">{{ __('synauth::users.form.password_confirmation') }}</label>
                        <x-synapse-password
                            class="@error('password_confirmation') has-error @enderror"
                            id="password_confirmation"
                            name="password_confirmation"
                            placeholder="{{ __('synauth::users.form.password_confirmation_placeholder') }}"
                            wire:model="password_confirmation"
                            @class([
                                'has-error' => $errors->has('form.protected'),
                            ])
                        />
                        @error('password_confirmation')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-box">
                        <label for="">Password Generator</label>
                        <x-synapse-password-generator
                            :length="12"
                            :model="['form.password', 'form.password_confirmation']"
                        />
                    </div>

                    {{-- Extension Point: User Information Fields --}}
                    @php
                        $hooks = \VmEngine\SynAuth\Facades\SynAuthExtension::getFormHooks(
                            \VmEngine\SynAuth\Livewire\Backend\UserForm::class,
                        );
                    @endphp
                    @foreach ($hooks as $hookIndex => $hook)
                        <div wire:key="user-form-hook-{{ $hookIndex }}">
                            {!! $hook($this) !!}
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Roles & Settings -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::users.form.roles_and_settings') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Roles -->
                    <div class="form-box required">
                        <label for="roles">{{ __('synauth::users.form.roles') }}</label>
                        <x-synapse-adv-select
                            wire-model="roles"
                            :multiple="true"
                            :options="$availableRoles
                                ->map(fn($role) => ['value' => $role->id, 'label' => $role->name])
                                ->toArray()"
                        />
                        @error('roles')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.roles_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="form-box required">
                        <label for="status">{{ __('synauth::users.form.status') }}</label>
                        <x-synapse-select
                            id="status"
                            name="status"
                            wire:model="status"
                            :options="$statusOptions"
                            :disabled="$isDevUser"
                        ></x-synapse-select>
                        @error('status')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::users.form.status_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Email Verified -->
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="email_verified"
                                name="email_verified"
                                type="checkbox"
                                wire:model="email_verified"
                                @if ($isDevUser) disabled @endif
                            >
                            <span>{{ __('synauth::users.form.email_verified') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.email_verified_help') }}
                        </p>
                    </div>

                    <!-- Two-Factor Authentication -->
                    <div class="form-box">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                class="form-checkbox"
                                id="two_factor_enabled"
                                name="two_factor_enabled"
                                type="checkbox"
                                wire:model="two_factor_enabled"
                            >
                            <span>{{ __('synauth::users.form.two_factor_enabled') }}</span>
                        </label>
                        <p class="ml-6 mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('synauth::users.form.two_factor_help') }}
                        </p>
                    </div>

                    <!-- Password Requirements Info Box -->
                    @if (!$isEditMode)
                        <div class="border-primary/20 bg-primary/5 mt-6 rounded-lg border p-4">
                            <div class="flex gap-3">
                                <div class="bg-primary/10 flex h-9 w-9 items-center justify-center rounded-full">
                                    <span class="fa-solid fa-shield-halved text-primary"></span>
                                </div>
                                <div class="flex-1">
                                    <h5 class="mb-2 font-medium text-gray-800 dark:text-white/90">
                                        {{ __('synauth::users.info.password_requirements_title') }}
                                    </h5>
                                    <ul class="space-y-1 text-sm text-gray-600 dark:text-gray-400">
                                        <li><span
                                                class="fa-solid fa-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_min_length') }}
                                        </li>
                                        <li><span
                                                class="fa-solid fa-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_uppercase') }}
                                        </li>
                                        <li><span
                                                class="fa-solid fa-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_lowercase') }}
                                        </li>
                                        <li><span
                                                class="fa-solid fa-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_number') }}
                                        </li>
                                        <li><span
                                                class="fa-solid fa-check text-success mr-2"></span>{{ __('synauth::users.info.password_req_symbol') }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Fixed Action Buttons -->
    <div class="card z-9 fixed bottom-0 right-0 m-5 shadow-gray-700">
        <div class="flex gap-2">
            <button
                class="btn primary mr-2"
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <span
                    wire:loading.remove
                    wire:target="save"
                >
                    <span class="fa-solid fa-save"></span> {{ __('synauth::users.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="fa-solid fa-spinner fa-spin"></span> {{ __('synauth::users.buttons.saving') }}
                </span>
            </button>
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::users.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>
