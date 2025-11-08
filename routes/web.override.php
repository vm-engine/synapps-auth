<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\VerifyEmail as ControllersVerifyEmail;
use VmEngine\SynAuth\Livewire\ForgotPassword;
use VmEngine\SynAuth\Livewire\Login;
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

// Guest routes
Route::group(['middleware' => ['guest']], function () {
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
