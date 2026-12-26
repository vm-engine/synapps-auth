<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\SendOtpCode;
use VmEngine\SynAuth\Notifications\SuspiciousLogin;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

const JAKARTA_IP = '81.2.69.160';
const SURABAYA_IP = '81.2.69.161';
const LONDON_IP = '89.160.20.112';

beforeEach(function () {
    Config::set('synapps.auth.features.suspicious_login', true);
    Config::set('synapps.auth.features.geoip', true);
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.login_credential', 'email');
    Config::set('synapps.auth.geoip.cloudflare_header', false);
    Config::set('synapps.auth.geoip.online_lookup', true);
    Config::set('synapps.auth.suspicious_login.max_speed_kmh', 1000);

    $this->storage = sys_get_temp_dir().'/synauth-geoip-'.bin2hex(random_bytes(4));
    $this->app->useStoragePath($this->storage);

    // ipinfo stands in for the location source: Jakarta, Surabaya (about 660 km away) and London
    $places = [
        JAKARTA_IP => ['ID', '-6.2,106.8'],
        SURABAYA_IP => ['ID', '-7.25,112.75'],
        LONDON_IP => ['GB', '51.5,-0.12'],
    ];
    Http::preventStrayRequests();
    Http::fake(function ($request) use ($places) {
        [$ip, $field] = array_slice(explode('/', $request->url()), 3);

        return Http::response($places[$ip][$field === 'loc' ? 1 : 0]);
    });

    Notification::fake();
    $this->user = User::factory()->create(['email' => 'u@example.com', 'password' => bcrypt('password')]);
});

afterEach(function () {
    File::deleteDirectory($this->storage);
});

function signInFrom(string $ip, string $device): array
{
    request()->server->set('REMOTE_ADDR', $ip);
    request()->cookies->set('synauth_device', $device);
    app()->forgetScopedInstances();

    return app(AuthService::class)->login('u@example.com', 'password');
}

test('the first recorded sign-in is the baseline: no notice and no code', function () {
    // a sign-in from before this feature: it has no device
    LoginAttempt::create(['email' => 'u@example.com', 'user_id' => $this->user->id, 'ip_address' => LONDON_IP, 'successful' => true, 'attempted_at' => now()->subMinute()]);

    expect(signInFrom(JAKARTA_IP, 'laptop')['success'])->toBeTrue();

    Notification::assertNothingSent();
    expect(LoginAttempt::latest('id')->first()->device_hash)->toBe(hash('sha256', 'laptop'));
});

test('a known device is silent', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(1)->days();

    expect(signInFrom(JAKARTA_IP, 'laptop')['success'])->toBeTrue();
    Notification::assertNothingSent();
});

test('a new device from a known country sends a notice and logs it', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(1)->days();

    expect(signInFrom(JAKARTA_IP, 'phone')['success'])->toBeTrue();

    Notification::assertSentTo($this->user, SuspiciousLogin::class);
    Notification::assertNotSentTo($this->user, SendOtpCode::class);
    expect(UserActivity::where('action', 'suspicious_login')->count())->toBe(1);
});

test('a new device from a new country needs an emailed code, then sends the notice', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(2)->days();

    $result = signInFrom(LONDON_IP, 'phone');

    expect($result['success'])->toBeFalse()->and($result['requires_2fa'])->toBeTrue();
    Notification::assertSentTo($this->user, SendOtpCode::class);
    Notification::assertNotSentTo($this->user, SuspiciousLogin::class);

    $code = Notification::sent($this->user, SendOtpCode::class)->first()->code;
    expect(app(AuthService::class)->verify2FA($this->user->id, $code)['success'])->toBeTrue();
    Notification::assertSentTo($this->user, SuspiciousLogin::class);
});

test('travel faster than the limit needs a code even on a known device', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(1)->hours();

    expect(signInFrom(LONDON_IP, 'laptop')['requires_2fa'] ?? false)->toBeTrue();
});

test('travel that is possible, or within the margin of error, is not flagged', function (string $ip, int $minutes) {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel($minutes)->minutes();

    expect(signInFrom($ip, 'laptop')['success'])->toBeTrue();
    Notification::assertNothingSent();
})->with([
    'a long flight' => [LONDON_IP, 60 * 24],
    'about 660 km in half an hour, coarse lookup' => [SURABAYA_IP, 30],
]);

test('without GeoIP a new device on a new IP needs a code', function () {
    Config::set('synapps.auth.features.geoip', false);
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(1)->days();

    expect(signInFrom(SURABAYA_IP, 'phone')['requires_2fa'] ?? false)->toBeTrue();
    Http::assertNothingSent();
});

test('a passkey sign-in from somewhere new only sends the notice', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(1)->hours();
    request()->server->set('REMOTE_ADDR', LONDON_IP);
    request()->cookies->set('synauth_device', 'phone');

    expect(app(AuthService::class)->loginWithPasskey($this->user->fresh())['success'])->toBeTrue();
    Notification::assertSentTo($this->user, SuspiciousLogin::class);
});

test('nothing happens while the feature is off', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    Config::set('synapps.auth.features.suspicious_login', false);
    $this->travel(1)->hours();

    expect(signInFrom(LONDON_IP, 'phone')['success'])->toBeTrue();
    Notification::assertNothingSent();
    expect(LoginAttempt::latest('id')->first()->device_hash)->toBeNull();
});

test('the email is translated', function () {
    // en and id carry the same keys
    $keys = fn (string $locale): array => array_keys(require __DIR__."/../../lang/{$locale}/suspicious_login.php");
    expect($keys('id'))->toBe($keys('en'));

    // and every sentence of the mail follows the locale (a throwaway one, so no real wording is asserted)
    app('translator')->addLines(collect($keys('en'))->mapWithKeys(fn (string $key): array => ["suspicious_login.{$key}" => "xx-{$key}"])->all(), 'xx', 'synauth');
    app()->setLocale('xx');

    $mail = (new SuspiciousLogin(LONDON_IP, 'GB', 'Firefox', 1))->toMail($this->user);

    expect([$mail->subject, $mail->greeting, ...$mail->introLines, $mail->actionText, ...$mail->outroLines])
        ->toBe(['xx-subject', 'xx-greeting', 'xx-intro', 'xx-details', 'xx-action', 'xx-warning']);
});

test('the code screen offers a resend to a user without 2FA', function () {
    signInFrom(JAKARTA_IP, 'laptop');
    $this->travel(2)->days();
    auth()->logout();
    request()->server->set('REMOTE_ADDR', LONDON_IP);
    request()->cookies->set('synauth_device', 'phone');

    Livewire::withCookie('synauth_device', 'phone')
        ->test(Login::class)
        ->set('credential', 'u@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertSet('requires2FA', true)
        ->assertSet('twoFactorMethod', 'email');
});
