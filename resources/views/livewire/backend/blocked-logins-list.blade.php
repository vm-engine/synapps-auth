<div x-data="{ pageName: 'Blocked Logins Management', isHome: false, drawerOpen: false }">
    @include('synapps::components.layouts.partials.loader')
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Confirmation Dialog -->
    <x-synapse-confirm-dialog />

    <!-- Main Content -->
    <div class="space-y-5 sm:space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="px-5 py-4 sm:px-6 sm:py-5">
                    <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                        {{ __('synauth::blocked_logins.title') }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        {{ __('synauth::blocked_logins.subtitle') }}
                    </p>
                </div>
                <div class="flex flex-col gap-3 px-5 pb-4 sm:my-auto sm:flex-row sm:items-center sm:pb-0">
                    <div class="input-group w-full sm:w-auto">
                        <button
                            class="input-group-item right btn"
                            type="button"
                            title="{{ __('synauth::blocked_logins.advanced_filter') }}"
                            @click="drawerOpen = true"
                        >
                            <span class="fa-solid fa-filter"></span>
                        </button>
                        <input
                            class="form-input w-full p-2"
                            id="search"
                            name="search"
                            type="text"
                            placeholder="{{ __('synauth::blocked_logins.search_placeholder') }}"
                            wire:model.live.debounce="search"
                        >
                    </div>
                </div>
            </div>

            <!-- Info Banner -->
            <div class="mx-5 mb-4 rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                <div class="flex">
                    <div class="shrink-0">
                        <span class="fa-solid fa-circle-info text-blue-400"></span>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800 dark:text-blue-300">
                            {{ __('synauth::blocked_logins.info.title') }}
                        </h3>
                        <div class="mt-2 text-sm text-blue-700 dark:text-blue-400">
                            <p>{{ __('synauth::blocked_logins.info.description') }}</p>
                        </div>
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
                                        <p>{{ __('synauth::blocked_logins.table.name') }}</p>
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
                                        <p>{{ __('synauth::blocked_logins.table.email') }}</p>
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
                                    <p>{{ __('synauth::blocked_logins.table.status') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.failed_attempts') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('failed_login_attempts')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'failed_login_attempts' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.blocked_until') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('blocked_until')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'blocked_until' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.last_failed_login') }}</p>
                                        <a
                                            href="#"
                                            wire:click.prevent="sortBy('last_failed_login_at')"
                                        >
                                            <span
                                                class="fa fa-solid {{ $sortField != 'last_failed_login_at' ? 'fa-sort' : ($sortDirection == 'asc' ? 'fa-sort-up' : 'fa-sort-down') }}"
                                            ></span>
                                        </a>
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.actions') }}</p>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->users as $user)
                                <tr wire:key="blocked-user-{{ $user->id }}">
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div class="shrink-0">
                                                <img
                                                    class="size-8 rounded-full"
                                                    src="{{ $user->avatar_url }}"
                                                    alt="{{ $user->name }}"
                                                >
                                            </div>
                                            <div>
                                                <p class="font-medium">{{ $user->name }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            <p>{{ $user->email }}</p>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->isBlocked())
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-sm font-medium text-red-700 dark:bg-red-900/30 dark:text-red-300"
                                                >
                                                    <span class="fa-solid fa-ban text-xs"></span>
                                                    {{ __('synauth::blocked_logins.status.blocked') }}
                                                </span>
                                            @elseif ($user->failed_login_attempts > 0)
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-yellow-100 px-2.5 py-0.5 text-sm font-medium text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-300"
                                                >
                                                    <span class="fa-solid fa-triangle-exclamation text-xs"></span>
                                                    {{ __('synauth::blocked_logins.status.failed_attempts') }}
                                                </span>
                                            @else
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-sm font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                                >
                                                    {{ __('synauth::blocked_logins.status.normal') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->failed_login_attempts > 0)
                                                <span
                                                    class="inline-flex items-center rounded-full bg-red-50 px-2 py-1 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400"
                                                >
                                                    {{ $user->failed_login_attempts }}
                                                </span>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->blocked_until && $user->blocked_until->isFuture())
                                                <div class="text-sm">
                                                    <p class="font-medium text-red-600 dark:text-red-400">
                                                        {{ $user->blocked_until->format('Y-m-d H:i') }}
                                                    </p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        ({{ $user->blocked_until->diffForHumans() }})
                                                    </p>
                                                </div>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->last_failed_login_at)
                                                <div class="text-sm">
                                                    <p>{{ $user->last_failed_login_at->format('Y-m-d H:i') }}</p>
                                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                                        {{ $user->last_failed_login_at->diffForHumans() }}
                                                    </p>
                                                </div>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-600">-</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex gap-1 text-center">
                                            @if ($user->isBlocked())
                                                <button
                                                    class="btn-icon success has-tooltip group"
                                                    type="button"
                                                    wire:click="unblockUser({{ $user->id }})"
                                                    wire:loading.attr="disabled"
                                                >
                                                    <span class="fa-solid fa-unlock"></span>
                                                    <span
                                                        class="tooltip">{{ __('synauth::blocked_logins.actions.unblock') }}</span>
                                                </button>
                                            @else
                                                <button
                                                    class="btn-icon primary has-tooltip group"
                                                    type="button"
                                                    wire:click="resetFailedAttempts({{ $user->id }})"
                                                    wire:loading.attr="disabled"
                                                >
                                                    <span class="fa-solid fa-rotate-left"></span>
                                                    <span
                                                        class="tooltip">{{ __('synauth::blocked_logins.actions.reset_attempts') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td
                                        class="py-12 text-center"
                                        colspan="7"
                                    >
                                        <div class="text-gray-500 dark:text-gray-400">
                                            <span
                                                class="fa-solid fa-circle-check mb-3 block text-4xl text-green-500"></span>
                                            <p class="text-lg font-medium">
                                                {{ __('synauth::blocked_logins.no_blocked_users') }}
                                            </p>
                                            <p class="mt-1 text-sm">
                                                {{ __('synauth::blocked_logins.no_blocked_users_description') }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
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

    <!-- Filter Drawer -->
    @php
        $advanceTitle = '<span class="fa-solid fa-filter mr-2"></span>' . __('synauth::blocked_logins.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$advanceTitle">
        <div class="space-y-6">
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::blocked_logins.filter_status') }}
                </label>
                <x-synapse-select
                    id="filterStatus"
                    name="filterStatus"
                    wire:model.live="filterStatus"
                    :options="$statusOptions"
                >
                </x-synapse-select>
            </div>

            <div class="mt-6">
                <button
                    class="btn w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="fa-solid fa-filter-circle-xmark"></span>
                    {{ __('synauth::blocked_logins.clear_filters') }}
                </button>
            </div>
        </div>
    </x-synapse-drawer>
</div>
