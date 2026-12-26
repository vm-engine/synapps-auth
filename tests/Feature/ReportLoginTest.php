<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\ReportLogin;
use VmEngine\SynAuth\Models\BlockedIp;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Notifications\SuspiciousLogin;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('synapps.auth.features.suspicious_login', true);
    Config::set('synapps.auth.features.geoip', false);
    Config::set('synapps.auth.features.email_verification', false);
    Config::set('synapps.auth.login_credential', 'email');
    Config::set('synapps.auth.security.ip_block_enabled', false);

    Notification::fake();
    $this->user = User::factory()->create(['email' => 'u@example.com', 'password' => bcrypt('password'), 'remember_token' => 'old-token']);
    $this->attempt = LoginAttempt::create([
        'email' => 'u@example.com', 'user_id' => $this->user->id, 'ip_address' => '8.8.8.8',
        'device_hash' => hash('sha256', 'intruder'), 'successful' => true, 'attempted_at' => now(),
    ]);
});

function reportUrl(LoginAttempt $attempt): string
{
    return URL::temporarySignedRoute('auth.login.report', now()->addDays(7), ['attempt' => $attempt->id]);
}

test('the notice carries a signed "not me" link', function () {
    $mail = (new SuspiciousLogin('8.8.8.8', null, 'Firefox', $this->attempt->id))->toMail($this->user);

    expect($mail->actionUrl)->toContain('/not-me/'.$this->attempt->id)->toContain('signature=');
});

test('opening the link changes nothing', function () {
    $this->get(reportUrl($this->attempt))->assertOk();

    expect($this->attempt->fresh()->successful)->toBeTrue()
        ->and(BlockedIp::count())->toBe(0)
        ->and($this->user->fresh()->remember_token)->toBe('old-token');
});

test('an altered or expired link is refused', function () {
    $url = reportUrl($this->attempt);
    // the host's error pages may turn a 403 into a redirect, so look at what was thrown
    $this->withoutExceptionHandling();

    expect(fn () => $this->get($url.'x'))->toThrow(InvalidSignatureException::class);
    $this->travel(8)->days();
    expect(fn () => $this->get($url))->toThrow(InvalidSignatureException::class);
});

test('confirming marks the sign-in, cancels remember me and blocks the IP', function () {
    Livewire::test(ReportLogin::class, ['attempt' => $this->attempt->id])
        ->call('report')
        ->assertSet('reported', true)
        ->assertSee(route('auth.password.request'));

    expect($this->attempt->fresh())->successful->toBeFalse()->failure_reason->toBe('reported_not_me')
        ->and($this->user->fresh()->remember_token)->not->toBe('old-token')
        // blocked for a day although failed-login IP blocking is switched off: detection turns it on
        ->and(BlockedIp::activeFor('8.8.8.8')?->blocked_until?->diffInHours(now(), true))->toBeGreaterThan(23)
        ->and(UserActivity::where('action', 'login.reported')->count())->toBe(1);

    $this->travel(1)->hours();
    // a second click does not extend the block
    $until = BlockedIp::first()->blocked_until;
    Livewire::test(ReportLogin::class, ['attempt' => $this->attempt->id])->call('report');
    expect(BlockedIp::first()->blocked_until->equalTo($until))->toBeTrue();
});

test('a reported browser is always asked for a code', function () {
    request()->cookies->set('synauth_device', 'owner');
    app(AuthService::class)->login('u@example.com', 'password');
    $this->attempt->update(['successful' => false, 'failure_reason' => 'reported_not_me']);
    auth()->logout();
    request()->cookies->set('synauth_device', 'intruder');

    expect(app(AuthService::class)->login('u@example.com', 'password')['requires_2fa'] ?? false)->toBeTrue();
});

test('the reported session is signed out on its next request', function () {
    Config::set('synapps.auth.features.two_factor', false);
    $this->startSession();
    request()->setLaravelSession(app('session.store'));
    request()->cookies->set('synauth_device', 'intruder');
    app(AuthService::class)->login('u@example.com', 'password');
    $current = LoginAttempt::latest('id')->first();
    expect(session('synauth_login_attempt'))->toBe($current->id);

    Route::middleware('web')->get('/_probe', fn () => auth()->check() ? 'in' : 'out');
    $this->get('/_probe')->assertSee('in');

    $current->update(['successful' => false, 'failure_reason' => 'reported_not_me']);

    $this->get('/_probe')->assertRedirect(route('auth.login'));
    expect(auth()->check())->toBeFalse();
});
