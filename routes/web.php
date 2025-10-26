<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;
use VmEngine\SynAuth\Livewire\Login;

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
    Route::get('/register', fn () => 'register')->name('register');
    Route::get('/password/reset', fn () => 'reset')->name('password.request');
});

Route::middleware('auth')->group(function () {
    Route::get('/users', fn () => 'users')->name('users');
    Route::get('/roles', fn () => 'roles')->name('roles');
    Route::post('/logout', LogoutController::class)->name('logout');
});
