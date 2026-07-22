<div x-data="{ pageName: 'User Management', isHome: false, drawerOpen: false }">
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        {{ __('synauth::users.title') }}
                    </h3>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    @if (auth()->user()->can('auth.users.create'))
                        <div>
                            <a
                                class="btn primary w-full justify-center sm:w-auto"
                                href="{{ backend_route('auth.users.create') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-plus"></span>
                                {{ __('synauth::users.create_user') }}
                            </a>
                        </div>
                    @endif
                    <div class="input-group w-full sm:w-auto">
                        <button
                            class="input-group-item right btn mr-[2px] rounded-lg bg-white dark:bg-surface-700 dark:text-gray-300 dark:border-surface-600"
                            type="button"
                            title="{{ __('synauth::users.advanced_filter') }}"
                            @click="drawerOpen = true"
                        >
                            <span class="fa-solid fa-filter"></span>
                        </button>
                        <input
                            class="form-input w-full p-2"
                            id="search"
                            name="search"
                            type="text"
                            placeholder="{{ __('synauth::users.search_placeholder') }}"
                            wire:model.live.debounce="search"
                        >
                    </div>
                </div>
            </div>
            <div class="border-t border-gray-100 dark:border-gray-800">
                <div class="max-w-full overflow-x-auto">
                    <table
                        class="datatable min-w-full"
                        width="100%"
                        cellspacing="0"
                    >
                        <thead>
                            <tr>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::users.name') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('name')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'name' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::users.email') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('email')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'email' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                @if (in_array(config('synapps.auth.login_credential', 'email'), ['username', 'both']))
                                    <th class="sortable">
                                        <div>
                                            <p>{{ __('synauth::users.username') }}</p>
                                            <a
                                                href="#"
                                                wire:click.prevent="sortBy('username')"
                                            >
                                                <span
                                                    class="fa fa-solid {{ $sortField != 'username' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                                ></span>
                                            </a>
                                        </div>
                                    </th>
                                @endif
                                <th>
                                    <p>{{ __('synauth::users.roles') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.status_column') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.email_verified') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.two_factor') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.blocked_until') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::users.created_at') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('created_at')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'created_at' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::users.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if ($user->isDev())
                                                <span class="fa-solid fa-crown text-warning"></span>
                                            @else
                                                <span class="fa-solid fa-user text-primary"></span>
                                            @endif
                                            <p class="font-medium">{{ $user->name }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-sm">{{ $user->email }}</p>
                                    </td>
                                    @if (in_array(config('synapps.auth.login_credential', 'email'), ['username', 'both']))
                                        <td>
                                            <p class="text-sm">{{ $user->username ?? '-' }}</p>
                                        </td>
                                    @endif
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($user->roles as $role)
                                                <span
                                                    wire:key="user-{{ $user->id }}-role-{{ $role->id }}"
                                                    class="@if ($role->level === 0) bg-warning/10 text-warning
                                                    @elseif ($role->level <= 5) bg-success/10 text-success
                                                    @else bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                                >
                                                    {{ $role->name }}
                                                </span>
                                            @empty
                                                <span
                                                    class="text-xs text-gray-400">{{ __('synauth::users.no_roles') }}</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->isBanned())
                                                <span
                                                    class="bg-danger/10 text-danger inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                                >
                                                    {{ __('synauth::users.filters.banned') }}
                                                </span>
                                            @elseif ($userService->canModifyUser(auth()->user(), $user) && !$user->isDev())
                                                <x-synapse-toggler
                                                    title="{{ __('synauth::users.toggle_status') }}"
                                                    wire:key="user-toggler-{{ $user->id }}-{{ $user->status }}"
                                                    :id="'user-status-toggler-' . $user->id"
                                                    :inline="true"
                                                    :checked="$user->isActive()"
                                                    @change="$wire.toggleStatus({{ $user->id }})"
                                                    activeColor="green"
                                                />
                                            @else
                                                <span
                                                    class="@if ($user->isActive()) bg-success/10 text-success
                                                    @else bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                                >
                                                    {{ $user->isActive() ? __('synauth::users.filters.active') : __('synauth::users.filters.inactive') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            @if ($user->email_verified_at)
                                                <span
                                                    class="fa-solid fa-circle-check text-success has-tooltip group"
                                                    title="{{ __('synauth::users.verified_at', ['date' => $user->email_verified_at->format('Y-m-d H:i')]) }}"
                                                >
                                                    <span
                                                        class="tooltip">{{ __('synauth::users.verified_at', ['date' => $user->email_verified_at->format('Y-m-d H:i')]) }}</span>
                                                </span>
                                            @else
                                                <span class="fa-solid fa-circle-xmark text-gray-400"></span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center justify-center">
                                            @if ($user->two_factor_enabled)
                                                <span class="fa-solid fa-lock text-success"></span>
                                            @else
                                                <span class="fa-solid fa-lock-open text-gray-400"></span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if ($user->blocked_until && $user->blocked_until->isFuture())
                                            <span
                                                class="bg-warning/10 text-warning has-tooltip group inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                            >
                                                {{ $user->blocked_until->format('Y-m-d H:i') }}
                                                <span
                                                    class="tooltip">{{ __('synauth::users.blocked_until_tooltip') }}</span>
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $user->created_at->format('Y-m-d H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->can('auth.users.update'))
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('auth.users.edit', ['userId' => $user->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="fa-solid fa-pen-to-square"></span>
                                                    <span class="tooltip">{{ __('synauth::users.edit') }}</span>
                                                </a>
                                            @endif

                                            @if (auth()->user()->can('auth.users.delete') &&
                                                    $userService->canModifyUser(auth()->user(), $user) &&
                                                    !$user->isDev() &&
                                                    auth()->user()->id !== $user->id)
                                                @if ($user->isBanned())
                                                    <button
                                                        class="btn-icon success has-tooltip group"
                                                        type="button"
                                                        wire:click="unbanUser({{ $user->id }})"
                                                    >
                                                        <span class="fa-solid fa-user-check"></span>
                                                        <span class="tooltip">{{ __('synauth::users.unban') }}</span>
                                                    </button>
                                                @else
                                                    <button
                                                        class="btn-icon warning has-tooltip group"
                                                        type="button"
                                                        @click="$wire.confirmBan({{ $user->id }}); $dispatch('open-modal-ban-user');"
                                                    >
                                                        <span class="fa-solid fa-user-slash"></span>
                                                        <span class="tooltip">{{ __('synauth::users.ban') }}</span>
                                                    </button>
                                                @endif

                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    type="button"
                                                    @click="
                                                        $wire.confirmDelete('{{ $user->delete_token }}');
                                                        $dispatch('confirm-dialog', {
                                                            title: '{{ __('synauth::users.delete_user_title') }}',
                                                            message: '{{ __('synauth::users.delete_user_message', ['name' => $user?->name ?? '']) }}',
                                                            confirmText: '{{ __('synauth::users.confirm_delete') }}',
                                                            cancelText: '{{ __('synauth::users.cancel') }}',
                                                            confirmColor: 'danger',
                                                            icon: 'fa-solid fa-trash',
                                                            onConfirm: () => {
                                                                $wire.deleteUser();
                                                            },
                                                            onCancel: () => {
                                                                $wire.cancelDelete();
                                                            }
                                                        });
                                                    "
                                                >
                                                    <span class="fa-solid fa-trash-can"></span>
                                                    <span class="tooltip">{{ __('synauth::users.delete') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="9"
                                    >
                                        @if ($search || $filterRole || $filterStatus || $filterEmailVerified || $filterBlocked || $filter2FA)
                                            {{ __('synauth::users.no_users_found') }}
                                        @else
                                            {{ __('synauth::users.no_users') }}
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex gap-2 p-3">
                <div class="flex-none p-1">
                    <select
                        class="shadow-theme-sm rounded-sm p-1"
                        id="perPage"
                        name="perPage"
                        wire:model.live="perPage"
                    >
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
                <div class="pagination-container flex-1 grow">
                    {{ $this->users->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Advanced Filters Drawer -->
    @php
        $filterTitle = '<span class="fa-solid fa-filter mr-2"></span>' . __('synauth::users.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$filterTitle">
        <div class="space-y-6">
            <!-- Role Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_role') }}
                </label>
                <x-synapse-select
                    id="filterRole"
                    name="filterRole"
                    wire:model.live="filterRole"
                    :options="['' => __('synauth::users.filters.all')] +
                        $roles->mapWithKeys(fn($v, $k) => [$v->id => $v->name])->toArray()"
                />
            </div>

            <!-- Status Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_status') }}
                </label>
                <x-synapse-select
                    id="filterStatus"
                    name="filterStatus"
                    wire:model.live="filterStatus"
                    :options="$statusOptions"
                >
                </x-synapse-select>
            </div>

            <!-- Email Verified Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_email_verified') }}
                </label>
                <x-synapse-select
                    id="filterEmailVerified"
                    name="filterEmailVerified"
                    wire:model.live="filterEmailVerified"
                    :options="$verifiedOptions"
                >
                </x-synapse-select>
            </div>

            <!-- Blocked Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_blocked') }}
                </label>
                <x-synapse-select
                    id="filterBlocked"
                    name="filterBlocked"
                    wire:model.live="filterBlocked"
                    :options="$blockedOptions"
                >
                </x-synapse-select>
            </div>

            <!-- 2FA Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::users.filter_2fa') }}
                </label>
                <x-synapse-select
                    id="filter2FA"
                    name="filter2FA"
                    wire:model.live="filter2FA"
                    :options="$twoFAOptions"
                >
                </x-synapse-select>
            </div>

            <!-- Clear Filters Button -->
            <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                <button
                    class="btn secondary w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="fa-solid fa-times mr-2"></span>
                    {{ __('synauth::users.clear_filters') }}
                </button>
            </div>
        </div>
    </x-synapse-drawer>

    <!-- Ban User Modal -->
    <x-synapse-modal
        name="ban-user"
        maxWidth="md"
    >
        <div class="p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="bg-warning/10 flex h-12 w-12 items-center justify-center rounded-full">
                    <span class="fa-solid fa-user-slash text-warning text-xl"></span>
                </div>
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                        {{ __('synauth::users.ban_user_title') }}
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::users.ban_user_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="mb-4">
                <label
                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                    for="banReason"
                >
                    {{ __('synauth::users.ban_reason') }}
                </label>
                <textarea
                    class="form-input w-full"
                    id="banReason"
                    name="banReason"
                    rows="3"
                    placeholder="{{ __('synauth::users.ban_reason_placeholder') }}"
                    wire:model="banReason"
                ></textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('synauth::users.ban_reason_help') }}
                </p>
            </div>

            <div class="flex gap-3">
                <button
                    class="btn danger flex-1"
                    type="button"
                    wire:click="banUser"
                >
                    <span class="fa-solid fa-user-slash mr-2"></span>
                    {{ __('synauth::users.confirm_ban') }}
                </button>
                <button
                    class="btn secondary flex-1"
                    type="button"
                    wire:click="cancelBan"
                >
                    {{ __('synauth::users.cancel') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>
