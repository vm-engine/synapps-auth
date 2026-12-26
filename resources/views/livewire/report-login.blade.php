<div>
    <div class="mb-6 text-center">
        <div class="bg-primary/10 mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full">
            <span class="ph ph-shield-warning text-primary text-3xl"></span>
        </div>
        <h2 class="mb-2 text-2xl font-bold">
            {{ __('synauth::suspicious_login.report.title') }}
        </h2>
        <p class="text-sm">
            {{ __('synauth::suspicious_login.report.summary', [
                'time' => $login->attempted_at?->isoFormat('llll'),
                'ip' => $login->ip_address ?? '-',
                'country' => $login->country_code ?? '-',
            ]) }}
        </p>
    </div>

    @if ($reported)
        <x-synapse-alert
            class="mb-4"
            type="success"
            :message="__('synauth::suspicious_login.report.done')"
        />

        <p class="mb-4 text-center text-sm">{{ __('synauth::suspicious_login.report.reset') }}</p>

        @if (config('synapps.auth.features.password_reset', true) && Route::has('auth.password.request'))
            <a
                class="btn primary w-full justify-center"
                href="{{ route('auth.password.request') }}"
            >
                {{ __('synauth::suspicious_login.report.reset_button') }}
            </a>
        @endif
    @else
        <p class="mb-4 text-center text-sm">
            {{ __('synauth::suspicious_login.report.explain', ['hours' => (int) config('synapps.auth.suspicious_login.ip_block_hours', 24)]) }}
        </p>

        @if ($login->ip_address === request()->ip())
            <x-synapse-alert
                class="mb-4"
                type="warning"
                :message="__('synauth::suspicious_login.report.own_ip')"
            />
        @endif

        <button
            class="btn danger w-full justify-center"
            type="button"
            wire:click="report"
            wire:loading.attr="disabled"
        >
            {{ __('synauth::suspicious_login.report.confirm') }}
        </button>
    @endif
</div>
