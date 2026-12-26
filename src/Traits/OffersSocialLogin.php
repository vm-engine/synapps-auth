<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use VmEngine\SynAuth\Services\SocialLoginService;

trait OffersSocialLogin
{
    /**
     * Providers to show a button for; empty when social login is off.
     *
     * @return array<string, array{label: string, driver: string, verified: string|bool|null}>
     */
    public function socialProviders(): array
    {
        return app(SocialLoginService::class)->providers();
    }
}
