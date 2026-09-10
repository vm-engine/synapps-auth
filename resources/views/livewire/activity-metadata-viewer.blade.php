<div>
    <x-synapse-modal
        name="activity-metadata-viewer"
        maxWidth="lg"
    >
        <div class="p-6">
            <h3 class="mb-4 text-lg font-semibold">{{ __('synauth::activity.metadata.heading') }}</h3>

            @if ($before === null && $after === null)
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('synauth::activity.metadata.empty') }}</p>
            @else
                <div class="grid grid-cols-1 {{ $before !== null && $after !== null ? 'md:grid-cols-2' : '' }} gap-6">
                    @if ($before !== null)
                        <div>
                            <h4 class="mb-2 text-sm font-semibold text-gray-500 dark:text-gray-400">
                                {{ __('synauth::activity.metadata.before') }}
                            </h4>
                            <table class="min-w-full text-sm">
                                <tbody>
                                    @foreach ($before as $key => $value)
                                        @php $changed = $after !== null && ($after[$key] ?? null) !== $value; @endphp
                                        <tr>
                                            <td
                                                class="pr-3 py-1 align-top font-mono text-xs text-gray-500 dark:text-gray-400">
                                                {{ $key }}</td>
                                            <td class="py-1 break-all {{ $changed ? 'font-semibold' : '' }}">
                                                {{ is_scalar($value) || $value === null ? $value : json_encode($value) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($after !== null)
                        <div>
                            <h4 class="mb-2 text-sm font-semibold text-gray-500 dark:text-gray-400">
                                {{ __('synauth::activity.metadata.after') }}
                            </h4>
                            <table class="min-w-full text-sm">
                                <tbody>
                                    @foreach ($after as $key => $value)
                                        @php $changed = $before !== null && ($before[$key] ?? null) !== $value; @endphp
                                        <tr>
                                            <td
                                                class="pr-3 py-1 align-top font-mono text-xs text-gray-500 dark:text-gray-400">
                                                {{ $key }}</td>
                                            <td class="py-1 break-all {{ $changed ? 'font-semibold' : '' }}">
                                                {{ is_scalar($value) || $value === null ? $value : json_encode($value) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    class="btn"
                    wire:click="$dispatch('close-modal-activity-metadata-viewer')"
                >
                    {{ __('synauth::activity.metadata.close') }}
                </button>
            </div>
        </div>
    </x-synapse-modal>
</div>
