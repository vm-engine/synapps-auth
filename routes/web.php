<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Livewire\Login;
use VmEngine\SynAuth\Livewire\Logout;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [Logout::class, 'logout'])->name('logout');
});
