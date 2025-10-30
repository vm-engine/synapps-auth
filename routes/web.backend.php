<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;
use VmEngine\SynAuth\Livewire\RoleCreate;
use VmEngine\SynAuth\Livewire\RoleEdit;
use VmEngine\SynAuth\Livewire\RoleList;
use VmEngine\SynAuth\Livewire\RolePermissions;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::group([], function () {
    Route::get('/users', fn () => 'users')->name('users.index');

    // Role Management
    Route::get('/roles', RoleList::class)->name('roles.index');
    Route::get('/roles/create', RoleCreate::class)->name('roles.create');
    Route::get('/roles/{role}/edit', RoleEdit::class)->name('roles.edit');
    Route::get('/roles/{role}/permissions', RolePermissions::class)->name('roles.permissions');

    Route::post('/logout', LogoutController::class)->name('logout');
});
