<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::middleware('auth')->group(function () {
    Route::get('/users', fn () => 'users')->name('users');
    Route::get('/roles', fn () => 'roles')->name('roles');
    Route::post('/logout', LogoutController::class)->name('logout');
});
