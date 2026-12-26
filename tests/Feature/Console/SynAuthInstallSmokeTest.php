<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\SocialLoginService;

uses(RefreshDatabase::class);

require_once __DIR__.'/../../Support/SynappsConfigLock.php';

/**
 * Smoke test for `synauth:install`, driving the actual interactive command
 * end-to-end (not a mock) to confirm the RegistersCspDomains trait wiring
 * and the added `synapps:config` chain don't break the install flow.
 */
beforeEach(function () {
    $this->configLock = lockSynappsConfig();
    $this->appsConfigFile = synapps_path('config/apps.json');
    $this->originalAppsConfig = File::get($this->appsConfigFile);

    $this->authConfigFile = synapps_path('config/auth.json');
    $this->originalAuthConfig = File::exists($this->authConfigFile)
        ? File::get($this->authConfigFile)
        : null;

    // synauth:install writes auth.json unconditionally (no merge), so run
    // against a clean slate like a real fresh install would see.
    File::delete($this->authConfigFile);
});

afterEach(function () {
    File::put($this->appsConfigFile, $this->originalAppsConfig);

    if ($this->originalAuthConfig === null) {
        File::delete($this->authConfigFile);
    } else {
        File::put($this->authConfigFile, $this->originalAuthConfig);
    }

    // The command recompiled synapps.json from the test answers; rebuild it from the restored files
    Artisan::call('synapps:config');

    fclose($this->configLock);
});

it('completes the full install flow and registers the reCAPTCHA/avatar CSP domains', function (bool $passkeys) {
    $passkeyDomain = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

    $command = $this->artisan('synauth:install')
        ->expectsConfirmation('Use Synapse Auth as default (standard "auth" middleware)?', 'yes')
        ->expectsConfirmation('Enable user registration?', 'yes')
        ->expectsConfirmation('Enable email verification?', 'yes')
        ->expectsConfirmation('Auto-login users after registration?', 'no')
        ->expectsConfirmation('Enable Two-Factor Authentication?', 'yes')
        ->expectsConfirmation('Enable Email OTP (code sent via email)?', 'yes')
        ->expectsConfirmation('Enable Authenticator App (TOTP)?', 'yes')
        ->expectsQuestion('TOTP Issuer Name', 'Smoke Test App')
        ->expectsQuestion('Number of backup codes to generate', '8')
        ->expectsConfirmation('Enable passkey sign-in?', $passkeys ? 'yes' : 'no');

    if ($passkeys) {
        $command->expectsQuestion('Passkey domain (rp_id)', $passkeyDomain);
    }

    // the passkey dataset also turns social login on, so both branches of each are driven
    $command->expectsConfirmation('Enable social login?', $passkeys ? 'yes' : 'no');

    if ($passkeys) {
        $command->expectsChoice('Social login providers', ['google', 'github'], array_map(
            fn (array $provider): string => $provider['label'],
            SocialLoginService::PROVIDERS,
        ));
    }

    if ($passkeys) {
        $command->expectsOutputToContain('cannot be used to sign in or register until its keys are in .env');
    }

    $command
        ->expectsConfirmation('Force OTP re-verification on remember-me restored sessions?', 'no')
        ->expectsConfirmation('Enable 2FA for API authentication?', 'yes')
        ->expectsConfirmation('Require 2FA for dev role users on API?', 'yes')
        ->expectsConfirmation('Enable remember me?', 'yes')
        ->expectsConfirmation('Enable password reset?', 'yes')
        ->expectsConfirmation('Allow inviting users by email?', 'yes')
        ->expectsConfirmation('Detect suspicious logins?', 'yes')
        ->expectsQuestion('Travel faster than this is impossible (km/h)', '900')
        ->expectsConfirmation('Show the country of sign-ins (GeoIP)?', 'yes')
        ->expectsConfirmation('Is this app served through Cloudflare?', 'no')
        ->expectsConfirmation('Look up countries online (ipinfo.io) when there is no MaxMind file?', 'yes')
        ->expectsChoice('Login credential type', 'email', ['email', 'username', 'both'])
        ->expectsQuestion('Max login attempts before blocking', '5')
        ->expectsQuestion('Block duration in minutes', '30')
        // not asked: suspicious login detection turns IP blocking on
        ->expectsQuestion('Max failed logins per IP before blocking', '20')
        ->expectsQuestion('IP block duration in minutes', '30')
        ->expectsConfirmation('Require OTP for dev role users?', 'yes')
        ->expectsQuestion('OTP expiry time in minutes', '10')
        ->expectsQuestion('Login failure reason enum class (FQCN)', 'VmEngine\SynAuth\Enums\LoginFailureReason')
        ->expectsConfirmation('Enable stronger password validation?', 'no')
        ->expectsConfirmation('Enable password expiry for all users?', 'yes')
        ->expectsQuestion('Expire passwords after how many days?', '60')
        ->expectsQuestion('Session lifetime in minutes', '120')
        ->expectsConfirmation('Expire session on browser close?', 'no')
        ->expectsQuestion('Override non backend auth route', '')
        ->expectsQuestion('Backend route path prefix', '/apps')
        ->expectsQuestion('Backend route name prefix', 'backend')
        ->expectsQuestion('Dev user name', 'Smoke Test Developer')
        ->expectsQuestion('Dev user email', 'smoketest@example.test')
        ->expectsQuestion('Dev user username', 'smoketestdev')
        ->expectsQuestion('Dev user password', 'Sm0keTest!234')
        ->expectsQuestion('Confirm dev user password', 'Sm0keTest!234')
        ->assertExitCode(0)
        ->run();

    // Dev user + role were actually created.
    expect(User::where('email', 'smoketest@example.test')->exists())->toBeTrue();

    // auth.json was written.
    expect(File::exists($this->authConfigFile))->toBeTrue();

    $authConfig = json_decode(File::get($this->authConfigFile), true);
    expect($authConfig['password']['expiry'])->toBe(['enabled' => true, 'days' => 60])
        ->and($authConfig['security']['ip_block_enabled'])->toBeTrue()
        ->and($authConfig['security']['max_ip_login_attempts'])->toBe(20)
        ->and($authConfig['security']['ip_block_duration_minutes'])->toBe(30)
        ->and($authConfig['features']['passkeys'])->toBe($passkeys)
        ->and($authConfig['passkeys'])->toBe(['rp_id' => $passkeys ? $passkeyDomain : ''])
        ->and($authConfig['features']['social_login'])->toBe($passkeys)
        ->and($authConfig['social']['providers'])->toBe($passkeys ? ['google', 'github'] : [])
        ->and($authConfig['social']['credentials'])->toBe($passkeys ? [
            'google' => ['client_id' => 'env::SOCIAL_GOOGLE_CLIENT_ID', 'client_secret' => 'env::SOCIAL_GOOGLE_CLIENT_SECRET'],
            'github' => ['client_id' => 'env::SOCIAL_GITHUB_CLIENT_ID', 'client_secret' => 'env::SOCIAL_GITHUB_CLIENT_SECRET'],
        ] : [])
        ->and($authConfig['features']['invitations'])->toBeTrue()
        ->and($authConfig['invitations'])->toBe(['expiry_hours' => 48])
        ->and($authConfig['features']['suspicious_login'])->toBeTrue()
        ->and($authConfig['suspicious_login'])->toBe(['max_speed_kmh' => 900, 'ip_block_hours' => 24])
        ->and($authConfig['features']['geoip'])->toBeTrue()
        ->and($authConfig['geoip'])->toBe([
            'cloudflare_header' => false,
            'online_lookup' => true,
            'maxmind' => ['account_id' => 'env::MAXMIND_ACCOUNT_ID', 'license_key' => 'env::MAXMIND_LICENSE_KEY'],
        ]);

    // The RegistersCspDomains trait added the reCAPTCHA/avatar domains.
    $appsConfig = json_decode(File::get($this->appsConfigFile), true);
    expect($appsConfig['csp']['script_src'])->toContain('https://www.google.com')
        ->and($appsConfig['csp']['frame_src'])->toContain('https://www.google.com')
        ->and($appsConfig['csp']['img_src'])->toContain('https://ui-avatars.com');

    // The chained synapps:config call recompiled without error.
    expect(File::exists(synapps_path('config/compiled/apps.json')))->toBeTrue();
})->with([
    'passkeys off' => [false],
    'passkeys on, domain set' => [true],
]);
