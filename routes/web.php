<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Livewire\ReportLogin;
use VmEngine\SynAuth\Livewire\TwoFactorSettings;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

// "Not me" link from the suspicious sign-in email: for guests and signed-in users alike. Opening it
// only shows the page (mail scanners follow links); the sign-in is reported by its button.
Route::livewire('/login/not-me/{attempt}', ReportLogin::class)
    ->whereNumber('attempt')
    ->middleware(['signed', 'throttle:6,1'])
    ->name('login.report');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::livewire('/settings/two-factor', TwoFactorSettings::class)->name('settings.two-factor');
});
