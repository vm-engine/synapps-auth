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
                    <div class="w-full sm:w-auto">
                        <x-synapse-search-box
                            id="search"
                            name="search"
                            :placeholder="__('synauth::blocked_logins.search_placeholder')"
                            wire:model.live.debounce="search"
                        >
                            <x-slot:trailing>
                                <button
                                    type="button"
                                    class="btn"
                                    title="{{ __('synauth::blocked_logins.advanced_filter') }}"
                                    @click="drawerOpen = true"
                                >
                                    <span class="ph ph-funnel"></span>
                                </button>
                            </x-slot:trailing>
                        </x-synapse-search-box>
                    </div>
                </div>
            </div>

            <!-- Info Banner -->
            <x-synapse-alert
                class="mx-5 mb-4"
                type="info"
                :dismissible="false"
                :title="__('synauth::blocked_logins.info.title')"
                :message="__('synauth::blocked_logins.info.description')"
            />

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
                                        <x-synapse-sort-icon
                                            field="name"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.email') }}</p>
                                        <x-synapse-sort-icon
                                            field="email"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th>
                                    <p>{{ __('synauth::blocked_logins.table.status') }}</p>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.failed_attempts') }}</p>
                                        <x-synapse-sort-icon
                                            field="failed_login_attempts"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.blocked_until') }}</p>
                                        <x-synapse-sort-icon
                                            field="blocked_until"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
                                    </div>
                                </th>
                                <th class="sortable">
                                    <div>
                                        <p>{{ __('synauth::blocked_logins.table.last_failed_login') }}</p>
                                        <x-synapse-sort-icon
                                            field="last_failed_login_at"
                                            :sort-field="$sortField"
                                            :sort-direction="$sortDirection"
                                        />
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
                                                <x-synapse-badge
                                                    color="danger"
                                                    icon="ph ph-prohibit"
                                                >
                                                    {{ __('synauth::blocked_logins.status.blocked') }}
                                                </x-synapse-badge>
                                            @elseif ($user->failed_login_attempts > 0)
                                                <x-synapse-badge
                                                    color="warning"
                                                    icon="ph ph-warning"
                                                >
                                                    {{ __('synauth::blocked_logins.status.failed_attempts') }}
                                                </x-synapse-badge>
                                            @else
                                                <x-synapse-badge color="gray">
                                                    {{ __('synauth::blocked_logins.status.normal') }}
                                                </x-synapse-badge>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center">
                                            @if ($user->failed_login_attempts > 0)
                                                <x-synapse-badge
                                                    color="danger"
                                                    size="sm"
                                                >
                                                    {{ $user->failed_login_attempts }}
                                                </x-synapse-badge>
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
                                                    <span class="ph ph-lock-open"></span>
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
                                                    <span class="ph ph-arrow-counter-clockwise"></span>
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
                                            <span class="ph ph-check-circle mb-3 block text-4xl text-green-500"></span>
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
        $advanceTitle = '<span class="ph ph-funnel mr-2"></span>' . __('synauth::blocked_logins.advanced_filter');
    @endphp
    <x-synapse-drawer :title="$advanceTitle">
        <div class="space-y-6">
            <div>
                <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('synauth::blocked_logins.filter_status') }}
                </label>
                <x-synapse-adv-select
                    wire-model="filterStatus"
                    :live="true"
                    :options="$statusOptions"
                />
            </div>

            <div class="mt-6">
                <button
                    class="btn w-full"
                    type="button"
                    wire:click="clearFilters"
                >
                    <span class="ph ph-funnel-x"></span>
                    {{ __('synauth::blocked_logins.clear_filters') }}
                </button>
            </div>
        </div>
    </x-synapse-drawer>
</div>
