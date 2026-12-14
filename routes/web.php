<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::get('dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('management/users', [UserManagementController::class, 'index'])->name('management.users.index');
    Route::post('management/users', [UserManagementController::class, 'store'])->name('management.users.store');
    Route::get('management/users/{user}', [UserManagementController::class, 'show'])->name('management.users.show');
    Route::put('management/users/{user}', [UserManagementController::class, 'update'])->name('management.users.update');
    Route::patch('management/users/{user}/status', [UserManagementController::class, 'status'])->name('management.users.status');
    Route::put('management/users/{user}/roles', [UserManagementController::class, 'roles'])->name('management.users.roles');
    Route::put('management/users/{user}/password', [UserManagementController::class, 'password'])->name('management.users.password');
    Route::get('management/roles', [RoleManagementController::class, 'index'])->name('management.roles.index');
    Route::post('management/roles', [RoleManagementController::class, 'store'])->name('management.roles.store');
    Route::put('management/roles/{role}', [RoleManagementController::class, 'update'])->name('management.roles.update');
    Route::put('management/roles/{role}/permissions', [RoleManagementController::class, 'assignPermissions'])->name('management.roles.permissions');
    Route::get('management/permissions', [RoleManagementController::class, 'permissions'])->name('management.permissions.index');
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

require __DIR__.'/settings.php';
