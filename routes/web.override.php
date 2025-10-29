<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\Register;
use VmEngine\SynAuth\Livewire\VerifyEmail;
use VmEngine\SynAuth\Services\AuthService;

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
    Route::get('/password/reset', fn () => 'reset')->name('password.request');
});

// Email verification routes
Route::group(['middleware' => ['auth']], function () {
    // Email verification notice page
    Route::get('/email/verify', VerifyEmail::class)->name('verification.notice');

    // Email verification handler
    Route::get('/email/verify/{id}/{hash}', function (Request $request, AuthService $authService, $id, $hash) {
        $result = $authService->verifyEmail((int) $id, $hash);

        if ($result['success']) {
            session()->flash('success', $result['message']);

            return redirect()->route(config('synapps.auth.routes.after_login'));
        }

        session()->flash('error', $result['message']);

        return redirect()->route('auth.verification.notice');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
});
