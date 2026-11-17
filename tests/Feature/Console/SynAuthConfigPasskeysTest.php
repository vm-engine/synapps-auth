<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * `synauth:config --no-prompts` fills in keys a newer version added, so an auth.json
 * written before passkeys and invitations existed gains them, and an existing passkey setup survives.
 * Runs against the real synapps config, restored afterwards (as the install smoke test does).
 */
beforeEach(function () {
    $this->authConfigFile = synapps_path('config/auth.json');
    $this->appsConfigFile = synapps_path('config/apps.json');
    $this->originalAuthConfig = File::exists($this->authConfigFile) ? File::get($this->authConfigFile) : null;
    $this->originalAppsConfig = File::get($this->appsConfigFile);
});

afterEach(function () {
    File::put($this->appsConfigFile, $this->originalAppsConfig);

    if ($this->originalAuthConfig === null) {
        File::delete($this->authConfigFile);
    } else {
        File::put($this->authConfigFile, $this->originalAuthConfig);
    }

    // --no-prompts recompiled synapps config from the test's auth.json; rebuild it from the restored files
    Artisan::call('synapps:config');
});

it('adds the passkey and invitation keys to an auth.json written before they existed', function () {
    File::put($this->authConfigFile, (string) json_encode(['features' => ['registration' => true]]));

    $this->artisan('synauth:config', ['--no-prompts' => true])->assertExitCode(0);

    $config = json_decode(File::get($this->authConfigFile), true);
    expect($config['features']['passkeys'])->toBeFalse()
        ->and($config['passkeys'])->toBe(['rp_id' => ''])
        ->and($config['features']['invitations'])->toBeFalse()
        ->and($config['invitations'])->toBe(['expiry_hours' => 48]);
});

it('keeps an existing passkey setup', function () {
    File::put($this->authConfigFile, (string) json_encode([
        'features' => ['passkeys' => true],
        'passkeys' => ['rp_id' => 'example.com'],
    ]));

    $this->artisan('synauth:config', ['--no-prompts' => true])->assertExitCode(0);

    $config = json_decode(File::get($this->authConfigFile), true);
    expect($config['features']['passkeys'])->toBeTrue()
        ->and($config['passkeys']['rp_id'])->toBe('example.com');
});
