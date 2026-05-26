<div
    class="relative overflow-y-auto"
    x-data="{ pageName: '{{ $isEditMode ? __('synauth::api_users.edit_api_user') : __('synauth::api_users.create_api_user') }}', isHome: false }"
>
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <div class="mb-16 grid grid-cols-1 gap-6 sm:grid-cols-2">
        <!-- Left Column: API User Information -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::api_users.form.user_information') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Name -->
                    <div class="form-box required">
                        <label for="name">{{ __('synauth::api_users.form.name') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('name') has-error @enderror"
                                id="name"
                                name="name"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.name_placeholder') }}"
                                wire:model="name"
                            >
                        </div>
                        @error('name')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div class="form-box required">
                        <label for="email">{{ __('synauth::api_users.form.email') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('email') has-error @enderror"
                                id="email"
                                name="email"
                                type="email"
                                placeholder="{{ __('synauth::api_users.form.email_placeholder') }}"
                                wire:model="email"
                            >
                        </div>
                        @error('email')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Username (Optional) -->
                    <div class="form-box">
                        <label for="username">{{ __('synauth::api_users.form.username') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input @error('username') has-error @enderror"
                                id="username"
                                name="username"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.username_placeholder') }}"
                                wire:model="username"
                            >
                        </div>
                        @error('username')
                            <p class="form-error-message">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Token Name (Create mode only) -->
                    @if (!$isEditMode)
                        <div class="form-box required">
                            <label for="tokenName">{{ __('synauth::api_users.form.token_name') }}</label>
                            <div class="input-group">
                                <input
                                    class="form-input @error('tokenName') has-error @enderror"
                                    id="tokenName"
                                    name="tokenName"
                                    type="text"
                                    placeholder="{{ __('synauth::api_users.form.token_name_placeholder') }}"
                                    wire:model="tokenName"
                                >
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::api_users.form.token_name_help') }}
                            </p>
                            @error('tokenName')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Allowed IPs (Create mode) -->
                        <div class="form-box">
                            <label for="allowedIps">{{ __('synauth::api_users.form.allowed_ips') }}</label>
                            <div class="input-group">
                                <textarea
                                    class="form-input @error('allowedIps') has-error @enderror"
                                    id="allowedIps"
                                    name="allowedIps"
                                    rows="3"
                                    placeholder="{{ __('synauth::api_users.form.allowed_ips_placeholder') }}"
                                    wire:model="allowedIps"
                                ></textarea>
                            </div>
                            <p class="form-hint">
                                {{ __('synauth::api_users.form.allowed_ips_help') }}
                            </p>
                            @error('allowedIps')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Right Column: Roles & Settings -->
        <div class="space-y-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">{{ __('synauth::api_users.form.roles_and_settings') }}</h3>
                </div>
                <div class="card-body">
                    <!-- Roles -->
                    <div class="form-box required">
                        <label for="roles">{{ __('synauth::api_users.form.roles') }}</label>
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
                                {{ __('synauth::api_users.form.roles_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- Status -->
                    <div class="form-box required">
                        <label for="status">{{ __('synauth::api_users.form.status') }}</label>
                        <x-synapse-select
                            id="status"
                            name="status"
                            wire:model="status"
                            :options="$statusOptions"
                        ></x-synapse-select>
                        @error('status')
                            <p class="form-error-message">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('synauth::api_users.form.status_help') }}
                            </p>
                        @enderror
                    </div>

                    <!-- API User Info Box -->
                    <div class="border-primary/20 bg-primary/5 mt-6 rounded-lg border p-4">
                        <div class="flex gap-3">
                            <div class="bg-primary/10 flex h-9 w-9 items-center justify-center rounded-full">
                                <span class="fa-solid fa-robot text-primary"></span>
                            </div>
                            <div class="flex-1">
                                <h5 class="mb-2 font-medium text-gray-800 dark:text-white/90">
                                    API User
                                </h5>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ __('synauth::api_users.info.api_user_description') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($isEditMode)
        <!-- API Tokens (Full Width) -->
        <div class="mb-6 card">
            <div class="card-header">
                <div class="flex items-center justify-between">
                    <h3 class="card-title">{{ __('synauth::api_users.token.section_title') }}</h3>
                </div>
            </div>
            <div class="card-body">
                <!-- Generate New Token -->
                <div class="mb-6">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="flex-1">
                            <input
                                class="form-input @error('newTokenName') has-error @enderror"
                                id="newTokenName"
                                name="newTokenName"
                                type="text"
                                placeholder="{{ __('synauth::api_users.form.token_name_placeholder') }}"
                                wire:model="newTokenName"
                            >
                            @error('newTokenName')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex-1">
                            <textarea
                                class="form-input @error('newTokenAllowedIps') has-error @enderror"
                                id="newTokenAllowedIps"
                                name="newTokenAllowedIps"
                                rows="1"
                                placeholder="{{ __('synauth::api_users.form.allowed_ips_placeholder') }}"
                                wire:model="newTokenAllowedIps"
                            ></textarea>
                            @error('newTokenAllowedIps')
                                <p class="form-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex-shrink-0">
                            <button
                                class="btn primary w-full sm:w-auto"
                                type="button"
                                wire:click="generateNewToken"
                                wire:loading.attr="disabled"
                            >
                                <span class="fa-solid fa-plus mr-1"></span>
                                {{ __('synauth::api_users.token.generate_new') }}
                            </button>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.form.allowed_ips_help') }}
                    </p>
                </div>

                <!-- Token List -->
                @if (count($tokens) > 0)
                    <div class="overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>{{ __('synauth::api_users.token.name') }}</th>
                                    <th>{{ __('synauth::api_users.token.allowed_ips') }}</th>
                                    <th>{{ __('synauth::api_users.signing_secret.column_label') }}</th>
                                    <th>{{ __('synauth::api_users.token.created_at') }}</th>
                                    <th>{{ __('synauth::api_users.token.last_used') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tokens as $token)
                                    <tr wire:key="token-{{ $token->id }}">
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <span class="fa-solid fa-key text-primary"></span>
                                                <span class="font-medium">{{ $token->name }}</span>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($editingTokenId === $token->id)
                                                <div class="flex items-center gap-2">
                                                    <textarea
                                                        class="form-input text-xs @error('editingTokenIps') has-error @enderror"
                                                        rows="2"
                                                        wire:model="editingTokenIps"
                                                    ></textarea>
                                                    <div class="flex flex-col gap-1">
                                                        <button
                                                            class="btn-icon success btn-xs"
                                                            type="button"
                                                            wire:click="updateTokenIps"
                                                        >
                                                            <span class="fa-solid fa-check"></span>
                                                        </button>
                                                        <button
                                                            class="btn-icon secondary btn-xs"
                                                            type="button"
                                                            wire:click="cancelEditTokenIps"
                                                        >
                                                            <span class="fa-solid fa-xmark"></span>
                                                        </button>
                                                    </div>
                                                </div>
                                                @error('editingTokenIps')
                                                    <p class="form-error-message">{{ $message }}</p>
                                                @enderror
                                            @else
                                                <button
                                                    class="group flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                                                    type="button"
                                                    wire:click="editTokenIps({{ $token->id }})"
                                                >
                                                    <span
                                                        class="fa-solid fa-pen-to-square text-xs opacity-0 transition group-hover:opacity-100"
                                                    ></span>
                                                    @if ($token->allowed_ips && count($token->allowed_ips) > 0)
                                                        {{ implode(', ', $token->allowed_ips) }}
                                                    @else
                                                        {{ __('synauth::api_users.token.all_ips') }}
                                                    @endif
                                                </button>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($token->hasSigningSecret())
                                                <div class="flex items-center gap-1">
                                                    <span class="badge success text-xs">
                                                        {{ __('synauth::api_users.signing_secret.configured') }}
                                                    </span>
                                                    <button
                                                        class="btn-icon warning btn-xs has-tooltip group"
                                                        type="button"
                                                        @click="$dispatch('confirm-dialog', {
                                                            title: '{{ __('synauth::api_users.signing_secret.confirm_rotate_title') }}',
                                                            message: '{{ __('synauth::api_users.signing_secret.confirm_rotate_message') }}',
                                                            confirmText: '{{ __('synauth::api_users.signing_secret.rotate') }}',
                                                            cancelText: '{{ __('synauth::api_users.buttons.cancel') }}',
                                                            confirmColor: 'warning',
                                                            icon: 'fa-solid fa-rotate',
                                                            onConfirm: () => { $wire.rotateSigningSecret({{ $token->id }}); }
                                                        })"
                                                    >
                                                        <span class="fa-solid fa-rotate"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::api_users.signing_secret.rotate') }}</span>
                                                    </button>
                                                    <button
                                                        class="btn-icon danger btn-xs has-tooltip group"
                                                        type="button"
                                                        @click="$dispatch('confirm-dialog', {
                                                            title: '{{ __('synauth::api_users.signing_secret.confirm_clear_title') }}',
                                                            message: '{{ __('synauth::api_users.signing_secret.confirm_clear_message') }}',
                                                            confirmText: '{{ __('synauth::api_users.signing_secret.clear') }}',
                                                            cancelText: '{{ __('synauth::api_users.buttons.cancel') }}',
                                                            confirmColor: 'danger',
                                                            icon: 'fa-solid fa-trash',
                                                            onConfirm: () => { $wire.clearSigningSecret({{ $token->id }}); }
                                                        })"
                                                    >
                                                        <span class="fa-solid fa-trash"></span>
                                                        <span
                                                            class="tooltip">{{ __('synauth::api_users.signing_secret.clear') }}</span>
                                                    </button>
                                                </div>
                                            @else
                                                <button
                                                    class="btn secondary btn-xs"
                                                    type="button"
                                                    wire:click="generateSigningSecret({{ $token->id }})"
                                                >
                                                    <span class="fa-solid fa-signature mr-1"></span>
                                                    {{ __('synauth::api_users.signing_secret.generate') }}
                                                </button>
                                            @endif
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $token->created_at->format('d M Y') }}
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $token->last_used_at?->diffForHumans() ?? __('synauth::api_users.token.never_used') }}
                                        </td>
                                        <td class="text-right">
                                            <button
                                                class="btn-icon danger btn-xs has-tooltip group"
                                                type="button"
                                                @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('synauth::api_users.token.revoke_title') }}',
                                                    message: '{{ __('synauth::api_users.token.revoke_message', ['name' => $token->name]) }}',
                                                    confirmText: '{{ __('synauth::api_users.token.revoke_confirm') }}',
                                                    cancelText: '{{ __('synauth::api_users.buttons.cancel') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'fa-solid fa-trash',
                                                    onConfirm: () => { $wire.revokeToken({{ $token->id }}); }
                                                })"
                                            >
                                                <span class="fa-solid fa-trash"></span>
                                                <span
                                                    class="tooltip">{{ __('synauth::api_users.token.revoke') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.token.no_tokens') }}
                    </p>
                @endif
            </div>
        </div>

        <!-- Client Tokens (Login Credentials) — Full Width -->
        <div class="mb-6 card">
            <div class="card-header">
                <h3 class="card-title">{{ __('synauth::api_users.client_token.section_title') }}</h3>
            </div>
            <div class="card-body">
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
                    {{ __('synauth::api_users.client_token.section_help') }}
                </p>

                <!-- Generate New Client Token -->
                <div class="mb-4">
                    <div class="flex gap-2">
                        <div class="flex-1">
                            <input
                                class="form-input @error('newClientTokenName') has-error @enderror"
                                id="newClientTokenName"
                                name="newClientTokenName"
                                type="text"
                                placeholder="{{ __('synauth::api_users.client_token.name_placeholder') }}"
                                wire:model="newClientTokenName"
                            >
                        </div>
                        <button
                            class="btn primary flex-shrink-0"
                            type="button"
                            wire:click="generateClientToken"
                            wire:loading.attr="disabled"
                        >
                            <span class="fa-solid fa-shield-halved mr-1"></span>
                            {{ __('synauth::api_users.client_token.generate_new') }}
                        </button>
                    </div>
                    @error('newClientTokenName')
                        <p class="form-error-message">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Client Token List -->
                @if (count($clientTokens) > 0)
                    <div class="overflow-x-auto">
                        <table class="datatable min-w-full">
                            <thead>
                                <tr>
                                    <th>{{ __('synauth::api_users.client_token.name') }}</th>
                                    <th>{{ __('synauth::api_users.client_token.created_at') }}</th>
                                    <th>{{ __('synauth::api_users.client_token.last_used') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clientTokens as $ctoken)
                                    <tr wire:key="client-token-{{ $ctoken->id }}">
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <span class="fa-solid fa-shield-halved text-primary"></span>
                                                <span class="font-medium">{{ $ctoken->name }}</span>
                                            </div>
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $ctoken->created_at->format('d M Y') }}
                                        </td>
                                        <td class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $ctoken->last_used_at?->diffForHumans() ?? __('synauth::api_users.token.never_used') }}
                                        </td>
                                        <td class="text-right">
                                            <button
                                                class="btn-icon danger btn-xs has-tooltip group"
                                                type="button"
                                                @click="$dispatch('confirm-dialog', {
                                                    title: '{{ __('synauth::api_users.client_token.revoke_title') }}',
                                                    message: '{{ __('synauth::api_users.client_token.revoke_message', ['name' => $ctoken->name]) }}',
                                                    confirmText: '{{ __('synauth::api_users.client_token.revoke_confirm') }}',
                                                    cancelText: '{{ __('synauth::api_users.buttons.cancel') }}',
                                                    confirmColor: 'danger',
                                                    icon: 'fa-solid fa-trash',
                                                    onConfirm: () => { $wire.revokeClientToken({{ $ctoken->id }}); }
                                                })"
                                            >
                                                <span class="fa-solid fa-trash"></span>
                                                <span
                                                    class="tooltip">{{ __('synauth::api_users.client_token.revoke') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.client_token.no_tokens') }}
                    </p>
                @endif
            </div>
        </div>
    @endif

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
                    <span class="fa-solid fa-save"></span> {{ __('synauth::api_users.buttons.save') }}
                </span>
                <span
                    wire:loading
                    wire:target="save"
                >
                    <span class="fa-solid fa-spinner fa-spin"></span> {{ __('synauth::api_users.buttons.saving') }}
                </span>
            </button>
            <button
                class="btn secondary"
                type="button"
                wire:click="cancel"
                wire:loading.attr="disabled"
            >
                {{ __('synauth::api_users.buttons.cancel') }}
            </button>
        </div>
    </div>

    <!-- Token Display Modal -->
    <x-synapse-modal
        name="token-display"
        maxWidth="lg"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="bg-success/10 flex h-12 w-12 items-center justify-center rounded-full">
                    <span class="fa-solid fa-key text-success text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::api_users.token_modal.title') }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.token_modal.subtitle') }}
                    </p>
                </div>
            </div>

            @if ($generatedToken)
                <div
                    class="mb-4"
                    x-data="{ copied: false }"
                >
                    <div class="bg-gray-100 dark:bg-gray-800 relative rounded-lg p-4 pr-12">
                        <input
                            class="sr-only"
                            id="generated-token-value"
                            type="text"
                            value="{{ $generatedToken }}"
                            readonly
                        >
                        <code class="break-all text-sm text-gray-800 dark:text-gray-200">{{ $generatedToken }}</code>
                        <button
                            class="absolute right-2 top-2 btn-icon primary"
                            type="button"
                            @click="
                                const tokenInput = document.getElementById('generated-token-value');
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(tokenInput.value).then(() => { copied = true; setTimeout(() => copied = false, 2000); });
                                } else {
                                    tokenInput.classList.remove('sr-only');
                                    tokenInput.select();
                                    document.execCommand('copy');
                                    tokenInput.classList.add('sr-only');
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                }
                            "
                        >
                            <span
                                x-show="!copied"
                                class="fa-solid fa-copy"
                            ></span>
                            <span
                                x-show="copied"
                                x-cloak
                                class="fa-solid fa-check text-success"
                            ></span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="border-warning/20 bg-warning/5 mb-4 rounded-lg border p-3">
                <div class="flex gap-2">
                    <span class="fa-solid fa-triangle-exclamation text-warning mt-0.5"></span>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        {{ __('synauth::api_users.token_modal.warning') }}
                    </p>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    class="btn primary"
                    type="button"
                    wire:click="closeTokenModal"
                >
                    {{ __('synauth::api_users.token_modal.close') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>

    <!-- Signing Secret Display Modal -->
    <x-synapse-modal
        name="signing-secret-display"
        maxWidth="lg"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="bg-success/10 flex h-12 w-12 items-center justify-center rounded-full">
                    <span class="fa-solid fa-signature text-success text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::api_users.signing_secret.generated_title') }}
                    </h3>
                </div>
            </div>

            @if ($generatedSigningSecret)
                <div
                    class="mb-4"
                    x-data="{ copied: false }"
                >
                    <div class="bg-gray-100 dark:bg-gray-800 relative rounded-lg p-4 pr-12">
                        <input
                            class="sr-only"
                            id="generated-signing-secret-value"
                            type="text"
                            value="{{ $generatedSigningSecret }}"
                            readonly
                        >
                        <code
                            class="break-all text-sm text-gray-800 dark:text-gray-200">{{ $generatedSigningSecret }}</code>
                        <button
                            class="btn-icon primary absolute right-2 top-2"
                            type="button"
                            @click="
                                const input = document.getElementById('generated-signing-secret-value');
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(input.value).then(() => { copied = true; setTimeout(() => copied = false, 2000); });
                                } else {
                                    input.classList.remove('sr-only');
                                    input.select();
                                    document.execCommand('copy');
                                    input.classList.add('sr-only');
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                }
                            "
                        >
                            <span
                                x-show="!copied"
                                class="fa-solid fa-copy"
                            ></span>
                            <span
                                x-show="copied"
                                x-cloak
                                class="fa-solid fa-check text-success"
                            ></span>
                        </button>
                    </div>
                </div>
            @endif

            <div class="border-warning/20 bg-warning/5 mb-4 rounded-lg border p-3">
                <div class="flex gap-2">
                    <span class="fa-solid fa-triangle-exclamation text-warning mt-0.5"></span>
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        {{ __('synauth::api_users.signing_secret.generated_warning') }}
                    </p>
                </div>
            </div>

            <div class="flex justify-end">
                <button
                    class="btn primary"
                    type="button"
                    wire:click="dismissGeneratedSigningSecret"
                >
                    {{ __('synauth::api_users.signing_secret.dismiss') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>
