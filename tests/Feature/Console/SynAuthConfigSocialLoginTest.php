<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

require_once __DIR__.'/../../Support/SynappsConfigLock.php';

/**
 * `synauth:config --no-prompts` adds the social login keys to an older auth.json and keeps an existing setup.
 */
beforeEach(function () {
    $this->configLock = lockSynappsConfig();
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

    fclose($this->configLock);
});

it('adds the social login keys, switched off', function () {
    File::put($this->authConfigFile, (string) json_encode(['features' => ['registration' => true]]));

    $this->artisan('synauth:config', ['--no-prompts' => true])->assertExitCode(0);

    $config = json_decode(File::get($this->authConfigFile), true);
    expect($config['features']['social_login'])->toBeFalse()
        ->and($config['social'])->toBe(['providers' => [], 'credentials' => []]);
});

it('keeps an existing provider setup', function () {
    $social = [
        'providers' => ['github'],
        'credentials' => ['github' => ['client_id' => 'env::MY_ID', 'client_secret' => 'env::MY_SECRET']],
    ];
    File::put($this->authConfigFile, (string) json_encode(['features' => ['social_login' => true], 'social' => $social]));

    $this->artisan('synauth:config', ['--no-prompts' => true])->assertExitCode(0);

    $config = json_decode(File::get($this->authConfigFile), true);
    expect($config['features']['social_login'])->toBeTrue()
        ->and($config['social'])->toBe($social);
});
