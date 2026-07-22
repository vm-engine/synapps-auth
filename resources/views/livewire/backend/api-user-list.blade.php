<div x-data="{ pageName: 'API Users', isHome: false, drawerOpen: false }">
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        {{ __('synauth::api_users.title') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::api_users.info.api_user_description') }}
                    </p>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    @if (auth()->user()->can('auth.api_users.create'))
                        <div>
                            <a
                                class="btn primary w-full justify-center sm:w-auto"
                                href="{{ backend_route('auth.api_users.create') }}"
                                wire:navigate
                            >
                                <span class="fa-solid fa-plus"></span>
                                {{ __('synauth::api_users.create_api_user') }}
                            </a>
                        </div>
                    @endif
                    <div class="input-group w-full sm:w-auto">
                        <button
                            class="input-group-item right btn mr-[2px] rounded-lg bg-white dark:bg-surface-700 dark:text-gray-300 dark:border-surface-600"
                            type="button"
                            title="{{ __('synauth::api_users.search_placeholder') }}"
                            @click="drawerOpen = true"
                        >
                            <span class="fa-solid fa-filter"></span>
                        </button>
                        <input
                            class="form-input w-full p-2"
                            id="search"
                            name="search"
                            type="text"
                            placeholder="{{ __('synauth::api_users.search_placeholder') }}"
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
                                        <p>{{ __('synauth::api_users.name') }}</p>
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
                                        <p>{{ __('synauth::api_users.email') }}</p>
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
                                <th>
                                    <p>{{ __('synauth::api_users.roles') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.status_column') }}</p>
                                </th>
                                <th>
                                    <p>{{ __('synauth::api_users.tokens') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::api_users.created_at') }}</p>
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
                                    <p>{{ __('synauth::api_users.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="api-user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <span class="fa-solid fa-robot text-primary"></span>
                                            <p class="font-medium">{{ $user->name }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-sm">{{ $user->email }}</p>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @forelse ($user->roles as $role)
                                                <span
                                                    wire:key="api-user-{{ $user->id }}-role-{{ $role->id }}"
                                                    class="@if ($role->level === 0) bg-warning/10 text-warning
                                                    @elseif ($role->level <= 5) bg-success/10 text-success
                                                    @else bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                                >
                                                    {{ $role->name }}
                                                </span>
                                            @empty
                                                <span
                                                    class="text-xs text-gray-400">{{ __('synauth::api_users.no_roles') }}</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if (auth()->user()->can('auth.api_users.update'))
                                                <x-synapse-toggler
                                                    title="{{ __('synauth::api_users.status_column') }}"
                                                    wire:key="api-user-toggler-{{ $user->id }}"
                                                    :id="'api-user-status-toggler-' . $user->id"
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
                                                    {{ $user->isActive() ? __('synauth::api_users.filters.active') : __('synauth::api_users.filters.inactive') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            class="bg-primary/10 text-primary inline-flex rounded-full px-2 py-1 text-xs font-medium"
                                        >
                                            {{ $user->api_tokens_count }}
                                        </span>
                                    </td>
                                    <td>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">
                                            {{ $user->created_at->format('Y-m-d H:i') }}
                                        </p>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            @if (auth()->user()->can('auth.api_users.update'))
                                                <a
                                                    class="btn-icon warning has-tooltip group"
                                                    href="{{ backend_route('auth.api_users.edit', ['userId' => $user->id]) }}"
                                                    wire:navigate
                                                >
                                                    <span class="fa-solid fa-pen-to-square"></span>
                                                    <span class="tooltip">{{ __('synauth::api_users.edit') }}</span>
                                                </a>
                                            @endif

                                            @if (auth()->user()->can('auth.api_users.delete'))
                                                <button
                                                    class="btn-icon danger has-tooltip group"
                                                    type="button"
                                                    @click="
                                                        $wire.confirmDelete('{{ $user->delete_token }}');
                                                        $dispatch('confirm-dialog', {
                                                            title: '{{ __('synauth::api_users.delete_title') }}',
                                                            message: '{{ __('synauth::api_users.delete_message', ['name' => $user?->name ?? '']) }}',
                                                            confirmText: '{{ __('synauth::api_users.confirm_delete') }}',
                                                            cancelText: '{{ __('synauth::api_users.cancel') }}',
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
                                                    <span class="tooltip">{{ __('synauth::api_users.delete') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-8 text-center text-gray-500 dark:text-gray-400"
                                        colspan="7"
                                    >
                                        @if ($search || $filterRole || $filterStatus)
                                            {{ __('synauth::api_users.no_api_users_found') }}
                                        @else
                                            {{ __('synauth::api_users.no_api_users') }}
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
                    </select>
                </div>
                <div class="pagination-container flex-1 grow">
                    {{ $this->users->links() }}
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Drawer -->
    @php
        $filterTitle = '<span class="fa-solid fa-filter mr-2"></span>Filters';
    @endphp
    <x-synapse-drawer :title="$filterTitle">
        <div class="space-y-6">
            <!-- Role Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::api_users.roles') }}
                </label>
                <x-synapse-select
                    id="filterRole"
                    name="filterRole"
                    wire:model.live="filterRole"
                    :options="['' => __('synauth::api_users.filters.all')] +
                        $roles->mapWithKeys(fn($v, $k) => [$v->id => $v->name])->toArray()"
                />
            </div>

            <!-- Status Filter -->
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::api_users.status_column') }}
                </label>
                <x-synapse-select
                    id="filterStatus"
                    name="filterStatus"
                    wire:model.live="filterStatus"
                    :options="$statusOptions"
                />
            </div>

            <!-- Clear Filters Button -->
            <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                <button
                    class="btn secondary w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="fa-solid fa-times mr-2"></span>
                    Clear Filters
                </button>
            </div>
        </div>
    </x-synapse-drawer>
</div>
