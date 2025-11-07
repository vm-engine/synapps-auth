<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use VmEngine\SynAuth\Http\Controllers\LogoutController;
use VmEngine\SynAuth\Livewire\Backend\ActivityLogViewer;
use VmEngine\SynAuth\Livewire\Backend\BlockedLoginsList;
use VmEngine\SynAuth\Livewire\Backend\RoleCreate;
use VmEngine\SynAuth\Livewire\Backend\RoleEdit;
use VmEngine\SynAuth\Livewire\Backend\RoleList;
use VmEngine\SynAuth\Livewire\Backend\RolePermissions;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Backend\UserList;

/*
|--------------------------------------------------------------------------
| SynAuth Web Routes
|--------------------------------------------------------------------------
|
| Authentication routes for the SynAuth package.
|
*/

Route::group([], function () {
    // User Management
    Route::get('/users', UserList::class)->name('users.index');
    Route::get('/users/create', UserForm::class)->name('users.create');
    Route::get('/users/{userId}/edit', UserForm::class)->name('users.edit');

    // Role Management
    Route::get('/roles', RoleList::class)->name('roles.index');
    Route::get('/roles/create', RoleCreate::class)->name('roles.create');
    Route::get('/roles/{role}/edit', RoleEdit::class)->name('roles.edit');
    Route::get('/roles/{role}/permissions', RolePermissions::class)->name('roles.permissions');

    // Activity Log
    Route::get('/activity-log', ActivityLogViewer::class)->name('activity_log.index');
    Route::get('/activity-log/search-users', [ActivityLogViewer::class, 'searchUser'])->name('activity_log.search_users');

    // Blocked Logins Management (Dev only)
    Route::get('/blocked-logins', BlockedLoginsList::class)->name('blocked_logins.index');

    Route::post('/logout', LogoutController::class)->name('logout');
});
