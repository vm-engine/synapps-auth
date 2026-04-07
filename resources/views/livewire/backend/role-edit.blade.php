<div
    class="relative overflow-y-auto"
    x-data="{ pageName: 'Edit Role', isHome: false }"
>
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Dev Role Warning -->
    @if ($isDevRole)
        <div class="mb-6 rounded-lg border border-warning/20 bg-warning/5 p-4">
            <div class="flex gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-warning/10">
                    <span class="fa-solid fa-crown text-warning"></span>
                </div>
                <div class="flex-1">
                    <h5 class="font-medium text-gray-800 dark:text-white/90 mb-2">
                        {{ __('synauth::roles.info.dev_role_warning_title') }}
                    </h5>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        {{ __('synauth::roles.info.dev_role_warning_message') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 mb-16">
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.role_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::roles.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::roles.form.name_placeholder') }}"
                                wire:model.live.debounce.300ms="name"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Slug -->
                    <div class="form-box required">
                        <label for="slug">{{ __('synauth::roles.form.slug') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input font-mono @error('slug') has-error @enderror"
                                id="slug"
                                name="slug"
                                type="text"
                                placeholder="{{ __('synauth::roles.form.slug_placeholder') }}"
                                wire:model="slug"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('slug')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.slug_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Level -->
                    <div class="form-box required">
                        <label for="level">{{ __('synauth::roles.form.level') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('level') has-error @enderror"
                                id="level"
                                name="level"
                                type="number"
                                min="{{ $isDevRole ? 0 : 1 }}"
                                max="999"
                                wire:model="level"
                                @if ($isDevRole) disabled @endif
                            >
                        </div>
                        @error('level')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.level_help') }}
                            </p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.based_on') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Based On -->
                    <div class="form-box">
                        <label for="based_on_id">{{ __('synauth::roles.form.based_on') }}</label>
                        <x-synapse-select
                            id="based_on_id"
                            name="based_on_id"
                            wire:model="based_on_id"
                            :options="$roleOptions"
                            :disabled="$isDevRole"
                        ></x-synapse-select>
                        @error('based_on_id')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {{ __('synauth::roles.form.based_on_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div class="form-box">
                        <label for="description">{{ __('synauth::roles.form.description') }}</label>
                        <div class="input-group">
                            <textarea
                                class="form-input @error('description') has-error @enderror"
                                id="description"
                                name="description"
                                rows="6"
                                placeholder="{{ __('synauth::roles.form.description_placeholder') }}"
                                wire:model="description"
                            ></textarea>
                        </div>
                        @error('description')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Info Box -->
                    @if ($userCount > 0)
                        <div class="rounded-lg border border-primary/20 bg-primary/5 p-4">
                            <div class="flex gap-3">
                                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-primary/10">
                                    <span class="fa-solid fa-users text-primary"></span>
                                </div>
                                <div class="flex-1">
                                    <h5 class="font-medium text-gray-800 dark:text-white/90 mb-2">
                                        {{ __('synauth::roles.info.active_role_title') }}
                                    </h5>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('synauth::roles.info.active_role_message', ['count' => $userCount]) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Access Control --}}
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::roles.form.access_control') }}</h3>
                </div>
                <div class="card-body space-y-4">
                    @if ($isDevRole)
                        <div class="rounded-lg border border-warning/20 bg-warning/5 p-3">
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                {{ __('synauth::roles.info.dev_access_locked') }}
                            </p>
                        </div>
                    @endif
                    <div
                        class="form-box"
                        @if ($isDevRole) style="opacity: 0.6; pointer-events: none;" @endif
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <label class="text-sm font-medium">{{ __('synauth::roles.form.can_access_frontend') }}</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ __('synauth::roles.form.can_access_frontend_help') }}
                                </p>
                            </div>
                            <x-synapse-toggler
                                wire:model="can_access_frontend"
                                id="can_access_frontend"
                                name="can_access_frontend"
                                activeColor="blue"
                            />
                        </div>
                    </div>
                    <div
                        class="form-box"
                        @if ($isDevRole) style="opacity: 0.6; pointer-events: none;" @endif
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <label class="text-sm font-medium">{{ __('synauth::roles.form.can_access_backend') }}</label>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ __('synauth::roles.form.can_access_backend_help') }}
                                </p>
                            </div>
                            <x-synapse-toggler
                                wire:model="can_access_backend"
                                id="can_access_backend"
                                name="can_access_backend"
                                activeColor="green"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fixed Action Buttons -->
    <div class="card fixed bottom-0 right-0 z-9 m-5 shadow-gray-700">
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
                    <span class="fa-solid fa-save"></span> {{ __('synauth::roles.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="fa-solid fa-spinner fa-spin"></span> {{ __('synauth::roles.buttons.saving') }}
                </span>
            </button>
            @if (!$role->isDev())
                <a
                    class="btn secondary mr-2"
                    href="{{ backend_route('auth.roles.permissions', ['role' => $role->id]) }}"
                    wire:navigate
                >
                    <span class="fa-solid fa-key"></span> {{ __('synauth::roles.buttons.manage_permissions') }}
                </a>
            @endif
            <button
                class="btn"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::roles.buttons.cancel') }}
            </button>
        </div>
    </div>
</div>
