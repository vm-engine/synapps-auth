<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Livewire\Login;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::group(['middleware' => ['guest']], function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', fn () => 'register')->name('register');
    Route::get('/password/reset', fn () => 'reset')->name('password.request');
});
