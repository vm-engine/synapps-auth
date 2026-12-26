<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Console\Commands\Concerns;

use VmEngine\SynAuth\Services\SocialLoginService;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;

/**
 * Social login questions shared by synauth:install and synauth:config. Client IDs and secrets
 * stay in .env: auth.json only holds env:: references, resolved by synapps:config.
 */
trait PromptsForSocialLogin
{
    protected function askSocialLogin(bool $current): bool
    {
        return confirm(
            label: 'Enable social login?',
            default: $current,
            hint: 'Sign in with Google, GitHub and others (laravel/socialite).'
        );
    }

    /**
     * @param  array<int, string>  $current
     * @return array<int, string>
     */
    protected function askSocialProviders(array $current): array
    {
        $selected = multiselect(
            label: 'Social login providers',
            options: array_map(fn (array $provider): string => $provider['label'], SocialLoginService::PROVIDERS),
            default: array_values(array_intersect($current, array_keys(SocialLoginService::PROVIDERS))),
            required: true,
            hint: 'Each one also needs its client ID and secret in .env before it can be used.',
        );

        return array_values(array_map(strval(...), $selected));
    }

    /**
     * The env:: references for each provider, keeping ones already set in auth.json.
     *
     * @param  array<int, string>  $providers
     * @param  array<string, mixed>  $current
     * @return array<string, mixed>
     */
    protected function socialCredentials(array $providers, array $current = []): array
    {
        $credentials = [];

        foreach ($providers as $provider) {
            $credentials[$provider] = $current[$provider] ?? [
                'client_id' => 'env::'.$this->socialEnvKey($provider, 'CLIENT_ID'),
                'client_secret' => 'env::'.$this->socialEnvKey($provider, 'CLIENT_SECRET'),
            ];
        }

        return $credentials;
    }

    /**
     * What is left to do by hand: the .env values and the callback URL to register.
     *
     * @param  array<int, string>  $providers
     */
    protected function hintSocialLoginSetup(array $providers, string $routePrefix): void
    {
        $prefix = trim($routePrefix, '/');
        $base = rtrim((string) config('app.url'), '/').($prefix === '' ? '' : '/'.$prefix);

        $this->components->warn('A selected provider cannot be used to sign in or register until its keys are in .env. Add them, then run `php artisan synapps:config`. Register each callback URL with its provider.');

        foreach ($providers as $provider) {
            $this->line('  • '.$this->socialEnvKey($provider, 'CLIENT_ID').' / '.$this->socialEnvKey($provider, 'CLIENT_SECRET'));
            $this->line('    '.$base.'/login/social/'.$provider.'/callback');
        }

        $this->line('  • Run `php artisan migrate` if the social_accounts table does not exist yet.');
    }

    private function socialEnvKey(string $provider, string $suffix): string
    {
        return 'SOCIAL_'.strtoupper($provider).'_'.$suffix;
    }
}
