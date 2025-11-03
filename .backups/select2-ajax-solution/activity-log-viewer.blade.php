<div
    x-data="{
        pageName: '{{ __('synauth::activity.title') }}',
        isHome: false,
        filtersExpanded: false,
        downloadCsv(filename, content) {
            const link = document.createElement('a');
            link.href = 'data:text/csv;base64,' + content;
            link.download = filename;
            link.click();
        }
    }"
    @download-csv.window="downloadCsv($event.detail.filename, $event.detail.content)"
>
    @include('synapps::components.layouts.partials.breadcrumbs')

    <!-- Filters Section -->
    <div class="card mb-6">
        <div
            class="card-header cursor-pointer"
            @click="filtersExpanded = !filtersExpanded"
        >
            <div class="flex items-center justify-between w-full">
                <h3 class="card-title">
                    <span class="fa-solid fa-filter mr-2"></span>
                    {{ __('synauth::activity.filters.title') }}
                </h3>
                <button
                    class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
                    type="button"
                >
                    <span
                        class="fa-solid fa-chevron-down transition-transform duration-200"
                        :class="{ 'rotate-180': filtersExpanded }"
                    ></span>
                </button>
            </div>
        </div>
        <div
            x-show="filtersExpanded"
            x-collapse
        >
            <div class="card-body">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Search -->
                    <div class="form-box">
                        <label for="search">{{ __('synauth::activity.filters.search') }}</label>
                        <div class="input-group">
                            <input
                                class="form-input"
                                id="search"
                                name="search"
                                type="text"
                                placeholder="{{ __('synauth::activity.filters.search_placeholder') }}"
                                wire:model.live.debounce.300ms="search"
                            >
                            @if ($search)
                                <button
                                    class="input-group-item right"
                                    type="button"
                                    wire:click="$set('search', '')"
                                >
                                    <span class="fa-solid fa-times text-gray-400"></span>
                                </button>
                            @endif
                        </div>
                    </div>

                    <!-- User Filter (Select2 with AJAX) -->
                    <div
                        class="form-box"
                        wire:ignore
                    >
                        <label for="filterUser">{{ __('synauth::activity.filters.user') }}</label>
                        <select
                            class="w-full"
                            id="filterUser"
                            name="filterUser"
                        >
                            @if ($filterUser)
                                @php
                                    $selectedUser = \VmEngine\SynAuth\Models\User::find($filterUser);
                                @endphp
                                @if ($selectedUser)
                                    <option
                                        value="{{ $selectedUser->id }}"
                                        selected
                                    >
                                        {{ $selectedUser->name }} ({{ $selectedUser->email }})
                                    </option>
                                @endif
                            @endif
                        </select>
                    </div>

                    <!-- Module Filter -->
                    <div class="form-box">
                        <label for="filterModule">{{ __('synauth::activity.filters.module') }}</label>
                        <x-synapse-select
                            id="filterModule"
                            name="filterModule"
                            wire:model.live="filterModule"
                            :options="['' => __('synauth::activity.filters.all_modules')] +
                                $this->modules->mapWithKeys(fn($m) => [$m => ucfirst($m)])->toArray()"
                        ></x-synapse-select>
                    </div>

                    <!-- Action Filter -->
                    <div class="form-box">
                        <label for="filterAction">{{ __('synauth::activity.filters.action') }}</label>
                        <x-synapse-select
                            id="filterAction"
                            name="filterAction"
                            wire:model.live="filterAction"
                            :options="['' => __('synauth::activity.filters.all_actions')] +
                                $this->actions->mapWithKeys(fn($a) => [$a => ucfirst($a)])->toArray()"
                        ></x-synapse-select>
                    </div>

                    <!-- Date From (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateFrom">{{ __('synauth::activity.filters.date_from') }}</label>
                        <x-synapse-datepicker
                            id="dateFrom"
                            name="dateFrom"
                            wire:model.live="dateFrom"
                            placeholder="{{ __('synauth::activity.filters.select_date') }}"
                        />
                    </div>

                    <!-- Date To (Flatpickr) -->
                    <div class="form-box">
                        <label for="dateTo">{{ __('synauth::activity.filters.date_to') }}</label>
                        <x-synapse-datepicker
                            id="dateTo"
                            name="dateTo"
                            wire:model.live="dateTo"
                            placeholder="{{ __('synauth::activity.filters.select_date') }}"
                        />
                    </div>
                </div>

                <!-- Filter Actions -->
                <div class="flex items-center gap-3 mt-4">
                    <button
                        class="btn"
                        type="button"
                        wire:click="clearFilters"
                    >
                        <span class="fa-solid fa-filter-circle-xmark mr-1"></span>
                        {{ __('synauth::activity.filters.clear') }}
                    </button>

                    <button
                        class="btn success"
                        type="button"
                        wire:click="exportCsv"
                        wire:loading.attr="disabled"
                    >
                        <span
                            wire:loading.remove
                            wire:target="exportCsv"
                        >
                            <span class="fa-solid fa-file-csv mr-1"></span>
                            {{ __('synauth::activity.actions.export_csv') }}
                        </span>
                        <span
                            wire:loading
                            wire:target="exportCsv"
                        >
                            <span class="fa-solid fa-spinner fa-spin mr-1"></span>
                            {{ __('synauth::activity.actions.exporting') }}
                        </span>
                    </button>

                    <div class="text-sm text-gray-600 dark:text-gray-400 ml-auto">
                        {{ __('synauth::activity.showing_results', ['count' => $this->activities->total()]) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity Log Table -->
    <div class="card">
        <div class="card-body">
            <div class="max-w-full overflow-x-auto">
                <table
                    class="min-w-full datatable"
                    width="100%"
                    cellspacing="0"
                >
                    <thead>
                        <tr>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('user_id')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.user') }}
                                    @if ($sortField === 'user_id')
                                        <span
                                            class="fa-solid fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('action')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.action') }}
                                    @if ($sortField === 'action')
                                        <span
                                            class="fa-solid fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('module')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.module') }}
                                    @if ($sortField === 'module')
                                        <span
                                            class="fa-solid fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                            <th>
                                <p>{{ __('synauth::activity.table.description') }}</p>
                            </th>
                            <th>
                                <p>{{ __('synauth::activity.table.ip_address') }}</p>
                            </th>
                            <th
                                class="cursor-pointer"
                                wire:click="sortBy('created_at')"
                            >
                                <p class="flex items-center gap-1">
                                    {{ __('synauth::activity.table.date') }}
                                    @if ($sortField === 'created_at')
                                        <span
                                            class="fa-solid fa-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} text-xs"
                                        ></span>
                                    @endif
                                </p>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->activities as $activity)
                            <tr wire:key="activity-{{ $activity->id }}">
                                <td>
                                    @if ($activity->user)
                                        <div>
                                            <p class="font-medium">{{ $activity->user->name }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ $activity->user->email }}</p>
                                        </div>
                                    @else
                                        <span class="text-gray-500 dark:text-gray-400 italic">
                                            {{ __('synauth::activity.system') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span
                                        class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                                        @if ($activity->action === 'created') bg-success/10 text-success
                                        @elseif ($activity->action === 'updated') bg-primary/10 text-primary
                                        @elseif ($activity->action === 'deleted') bg-danger/10 text-danger
                                        @elseif (in_array($activity->action, ['login', 'logout'])) bg-info/10 text-info
                                        @else bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300 @endif"
                                    >
                                        {{ ucfirst($activity->action) }}
                                    </span>
                                </td>
                                <td>
                                    <p class="font-mono text-sm">{{ $activity->module ?? '-' }}</p>
                                    @if ($activity->feature)
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $activity->feature }}
                                        </p>
                                    @endif
                                </td>
                                <td>
                                    <p class="text-sm">{{ Str::limit($activity->description ?? '-', 80) }}</p>
                                </td>
                                <td>
                                    <p class="font-mono text-xs text-gray-600 dark:text-gray-400">
                                        {{ $activity->ip_address ?? '-' }}
                                    </p>
                                </td>
                                <td>
                                    <p class="text-sm">{{ $activity->created_at->format('Y-m-d') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $activity->created_at->format('H:i:s') }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td
                                    class="text-center py-8 text-gray-500 dark:text-gray-400"
                                    colspan="6"
                                >
                                    @if ($search || $filterUser || $filterModule || $filterAction)
                                        <span class="fa-solid fa-filter-circle-xmark text-4xl mb-3 block"></span>
                                        {{ __('synauth::activity.no_results') }}
                                    @else
                                        <span class="fa-solid fa-clock-rotate-left text-4xl mb-3 block"></span>
                                        {{ __('synauth::activity.no_activities') }}
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination with Per Page Selector -->
            @if ($this->activities->hasPages() || $this->activities->total() > 10)
                <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Per Page Selector -->
                    <div class="flex items-center gap-2">
                        <select
                            class="shadow-theme-sm rounded-sm p-1"
                            id="perPage"
                            name="perPage"
                            wire:model.live="perPage"
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="200">200</option>
                        </select>
                    </div>

                    <!-- Pagination Links -->
                    <div class="flex-1 grow pagination-container">
                        {{ $this->activities->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Select2 Assets and Initialization --}}
    @assets
        <script
            src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"
        ></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <link
            href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css"
            rel="stylesheet"
        >
        <style>
            /* Select2 Styling */
            .select2-container--default .select2-selection--single {
                border: 1px solid rgb(209 213 219);
                border-radius: 0.5rem;
                height: 2.75rem;
                display: flex;
                align-items: center;
            }

            .dark .select2-container--default .select2-selection--single {
                background-color: rgb(17 24 39);
                border-color: rgb(55 65 81);
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                padding-left: 0.75rem;
                padding-right: 2rem;
                line-height: 2.75rem;
                color: rgb(17 24 39);
            }

            .dark .select2-container--default .select2-selection--single .select2-selection__rendered {
                color: rgb(229 231 235);
            }

            .select2-container--default .select2-selection--single .select2-selection__placeholder {
                color: rgb(107 114 128);
            }

            .dark .select2-container--default .select2-selection--single .select2-selection__placeholder {
                color: rgb(156 163 175);
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 2.75rem;
                right: 0.75rem;
            }

            .select2-container--default .select2-results__option--highlighted {
                background-color: rgb(219 234 254);
                color: rgb(29 78 216);
            }

            .dark .select2-dropdown {
                background-color: rgb(17 24 39);
                border-color: rgb(55 65 81);
            }

            .dark .select2-container--default .select2-results__option {
                color: rgb(229 231 235);
            }

            .dark .select2-container--default .select2-search--dropdown .select2-search__field {
                background-color: rgb(31 41 55);
                border-color: rgb(55 65 81);
                color: rgb(229 231 235);
            }

            .select2-container {
                width: 100% !important;
            }
        </style>
    @endassets

    @script
        <script>
            $(document).ready(function() {
                const $userSelect = $('#filterUser');

                // Initialize Select2 with AJAX
                $userSelect.select2({
                    placeholder: '{{ __('synauth::activity.filters.all_users') }}',
                    allowClear: true,
                    minimumInputLength: 2,
                    ajax: {
                        url: '{{ route('backend.auth.activity_log.search_users') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term, // search term
                                page: params.page || 1
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data.results,
                                pagination: {
                                    more: data.pagination.more
                                }
                            };
                        },
                        cache: true
                    }
                });

                // Sync Select2 changes to Livewire
                $userSelect.on('change', function(e) {
                    const value = $(this).val();
                    @this.set('filterUser', value || null);
                });

                // Listen for Livewire updates to sync back to Select2
                Livewire.hook('commit', ({
                    component,
                    commit,
                    respond,
                    succeed,
                    fail
                }) => {
                    succeed(({
                        snapshot,
                        effect
                    }) => {
                        queueMicrotask(() => {
                            const wireValue = @this.get('filterUser');
                            if ($userSelect.val() != wireValue) {
                                if (!wireValue) {
                                    $userSelect.val(null).trigger('change.select2');
                                }
                            }
                        });
                    });
                });
            });
        </script>
    @endscript
</div>
