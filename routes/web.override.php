<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\ProfileEmailVerification;
use VmEngine\SynAuth\Http\Controllers\VerifyEmail as ControllersVerifyEmail;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Login;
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
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');

    // Password reset routes
    Route::get('/password/reset', ForgotPassword::class)->name('password.request');
    Route::get('/password/reset/{token}', ResetPassword::class)->name('password.reset');

    // Email verification notice page
    Route::get('/email/verify', VerifyEmail::class)->name('verification.notice');

    // Email verification handler
    Route::get('/email/verify/{id}/{hash}', ControllersVerifyEmail::class)
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
});

// Authenticated routes
Route::group(['middleware' => ['auth']], function () {
    Route::get('/', function () {
        return redirect()->route(backend_route(config('synapps.auth.routes.after_login'), nameOnly: true));
    });
    // Profile management routes
    Route::get('/profile', EditProfile::class)->name('profile.edit');
    Route::get('/profile/security', Security::class)->name('profile.security');
    Route::get('/profile/activity', ActivityLog::class)->name('profile.activity');

    // Profile email change verification
    Route::get('/profile/email/verify/{id}/{token}', ProfileEmailVerification::class)
        ->middleware(['signed', 'throttle:6,1'])->name('profile.email.verify');
});
