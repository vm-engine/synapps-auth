<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;
use VmEngine\SynAuth\Http\Controllers\ProfileEmailVerification;
use VmEngine\SynAuth\Http\Controllers\SocialLoginController;
use VmEngine\SynAuth\Http\Controllers\StopImpersonationController;
use VmEngine\SynAuth\Http\Controllers\VerifyEmail as ControllersVerifyEmail;
use VmEngine\SynAuth\Livewire\AcceptInvitation;
use VmEngine\SynAuth\Livewire\ForcePasswordChange;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\OtpChallenge;
use VmEngine\SynAuth\Livewire\Profile\ActivityLog;
use VmEngine\SynAuth\Livewire\Profile\EditProfile;
use VmEngine\SynAuth\Livewire\Profile\Security;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Livewire\ResetPassword;
use VmEngine\SynAuth\Livewire\VerifyEmail;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

$prefix = config('synapps.auth.routes.override_prefix', '');
if ($prefix !== '' && strpos($prefix, '/') !== 0) {
    $prefix = '/'.$prefix;
}

// Guest routes
Route::group(['prefix' => $prefix, 'middleware' => ['guest']], function () {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/register', Register::class)->name('register');

    // Password reset routes
    Route::livewire('/password/reset', ForgotPassword::class)->name('password.request');
    Route::livewire('/password/reset/{token}', ResetPassword::class)->name('password.reset');

    // Invitation link: the invited user chooses a password (InvitationService checks the stamp)
    Route::livewire('/invitation/{user}/{stamp}', AcceptInvitation::class)
        ->whereNumber('user')
        ->middleware('throttle:6,1')
        ->name('invitation.accept');

    // Email verification notice page
    Route::livewire('/email/verify', VerifyEmail::class)->name('verification.notice');

    // Email verification handler
    Route::get('/email/verify/{id}/{hash}', ControllersVerifyEmail::class)
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
});

// Social sign-in (404 unless features.social_login and the provider are set up)
Route::group(['prefix' => $prefix, 'middleware' => ['throttle:10,1']], function () {
    Route::get('/login/social/{provider}', [SocialLoginController::class, 'redirect'])
        ->middleware('guest')->name('social.redirect');

    // Not guest-only: connecting a provider from the profile page comes back here too
    Route::get('/login/social/{provider}/callback', [SocialLoginController::class, 'callback'])
        ->name('social.callback');
});

// Authenticated routes
Route::group(['middleware' => ['auth']], function () {
    // OTP Challenge page (used by otp-protect middleware)
    Route::livewire('/otp-challenge', OtpChallenge::class)->name('otp-challenge');

    // Forced password change for users with a temporary password (RequirePasswordChange middleware)
    Route::livewire('/password/change', ForcePasswordChange::class)->name('password.change');

    // Frontend-accessible logout (no backend-access middleware required)
    Route::post('/logout', LogoutController::class)->name('logout.frontend');

    // End dev impersonation (not behind backend-access: the impersonated user may lack it)
    Route::post('/impersonate/stop', StopImpersonationController::class)->name('impersonate.stop');

    // Profile management routes
    Route::livewire('/profile', EditProfile::class)->name('profile.edit');
    Route::livewire('/profile/security', Security::class)->name('profile.security');
    Route::livewire('/profile/activity', ActivityLog::class)->name('profile.activity');

    // Profile email change verification
    Route::get('/profile/email/verify/{id}/{token}', ProfileEmailVerification::class)
        ->middleware(['signed', 'throttle:6,1'])->name('profile.email.verify');
});
