<div class="container mx-auto px-4 py-8">
    <div class="max-w-6xl mx-auto">
        {{-- Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ __('synauth::profile.activity.heading') }}</h1>
            <p class="mt-2 text-sm text-gray-600">{{ __('synauth::profile.activity.description') }}</p>
        </div>

        {{-- Profile Navigation --}}
        @include('synauth::components.profile-nav', ['current' => 'activity', 'layout' => $layout])

        {{-- Filters --}}
        <div class="card mb-6">
            <div class="card-body">
                <h2 class="text-lg font-semibold mb-4">{{ __('synauth::profile.activity.filters') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    {{-- Search --}}
                    <div class="form-box">
                        <label for="searchTerm">{{ __('synauth::profile.activity.search') }}</label>
                        <input
                            id="searchTerm"
                            type="text"
                            wire:model.live.debounce.300ms="searchTerm"
                            class="form-input"
                            placeholder="{{ __('synauth::profile.activity.search_placeholder') }}"
                        />
                    </div>

                    {{-- Action Filter --}}
                    <div class="form-box">
                        <label for="actionFilter">{{ __('synauth::profile.activity.filter_action') }}</label>
                        <select
                            id="actionFilter"
                            wire:model.live="actionFilter"
                            class="form-input"
                        >
                            <option value="">{{ __('synauth::profile.activity.actions.all') }}</option>
                            @foreach ($actionTypes as $actionType)
                                <option value="{{ $actionType }}">
                                    {{ __('synauth::profile.activity.actions.' . $actionType, [], $actionType) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Date From --}}
                    <div class="form-box">
                        <label for="dateFrom">{{ __('synauth::profile.activity.filter_date_from') }}</label>
                        <input
                            id="dateFrom"
                            type="date"
                            wire:model.live="dateFrom"
                            class="form-input"
                        />
                    </div>

                    {{-- Date To --}}
                    <div class="form-box">
                        <label for="dateTo">{{ __('synauth::profile.activity.filter_date_to') }}</label>
                        <input
                            id="dateTo"
                            type="date"
                            wire:model.live="dateTo"
                            class="form-input"
                        />
                    </div>
                </div>

                {{-- Clear Filters --}}
                @if ($searchTerm || $actionFilter || $dateFrom || $dateTo)
                    <div class="mt-4">
                        <button
                            type="button"
                            wire:click="clearFilters"
                            class="btn btn-sm btn-secondary"
                        >
                            {{ __('synauth::profile.activity.clear_filters') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Activity Table --}}
        <div class="card">
            <div class="card-body p-0">
                @if ($activities->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                    >
                                        {{ __('synauth::profile.activity.date') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                    >
                                        {{ __('synauth::profile.activity.action') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                    >
                                        {{ __('synauth::profile.activity.description') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                    >
                                        {{ __('synauth::profile.activity.ip_address') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($activities as $activity)
                                    <tr
                                        wire:key="activity-{{ $activity->id }}"
                                        class="hover:bg-gray-50"
                                    >
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <div class="flex flex-col">
                                                <span>{{ $activity->created_at->format('M d, Y') }}</span>
                                                <span
                                                    class="text-xs text-gray-500">{{ $activity->created_at->format('h:i A') }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"
                                            >
                                                {{ __('synauth::profile.activity.actions.' . $activity->action, [], $activity->action) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <div class="max-w-md">
                                                {{ Str::limit($activity->description, 100) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $activity->ip_address ?? 'N/A' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="px-6 py-4 border-t border-gray-200">
                        {{ $activities->links() }}
                    </div>
                @else
                    <div class="px-6 py-12 text-center">
                        <svg
                            class="mx-auto h-12 w-12 text-gray-400"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                            ></path>
                        </svg>
                        <p class="mt-4 text-sm text-gray-500">{{ __('synauth::profile.activity.empty') }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
