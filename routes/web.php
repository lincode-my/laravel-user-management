<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\PasswordResetLinkController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:login');
    Route::get('settings', [SettingController::class, 'show']);

    Route::middleware('auth')->group(function () {
        Route::get('session', [SessionController::class, 'show']);
        Route::post('logout', [SessionController::class, 'destroy']);

        Route::put('profile', [ProfileController::class, 'update'])->middleware('permission:profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('permission:profile.update');
        Route::patch('profile/theme', [ProfileController::class, 'updateTheme'])->middleware('permission:profile.update');

        Route::get('activity', [ActivityController::class, 'index'])->middleware('permission:activity-log.read');

        Route::put('settings/{section}', [SettingController::class, 'update']);

        Route::get('users/export', [UserController::class, 'export'])->middleware('permission:user.export');
        Route::post('users/{user}/restore', [UserController::class, 'restore'])->withTrashed()->middleware('permission:user.restore');
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->middleware('permission:user.update');
        Route::post('users/{user}/password-reset', [UserController::class, 'resetPassword'])->middleware('permission:user.reset_password');
        Route::get('users', [UserController::class, 'index'])->middleware('permission:user.read');
        Route::post('users', [UserController::class, 'store'])->middleware('permission:user.create');
        Route::get('users/{user}', [UserController::class, 'show'])->middleware('permission:user.read,user.update');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:user.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->middleware('permission:user.delete');

        Route::post('roles/{role}/duplicate', [RoleController::class, 'duplicate'])->middleware('permission:role.create');
        Route::get('roles', [RoleController::class, 'index'])->middleware('permission:role.read,user.read,user.create,user.update');
        Route::post('roles', [RoleController::class, 'store'])->middleware('permission:role.create');
        Route::get('roles/{role}', [RoleController::class, 'show'])->middleware('permission:role.read,role.update');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('permission:role.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:role.delete');

        Route::post('permissions/{permission}/detach', [PermissionController::class, 'detach'])->middleware('permission:permission.delete');
        Route::get('permissions', [PermissionController::class, 'index'])->middleware('permission:permission.read,role.create,role.update,role.assign_permission');
        Route::post('permissions', [PermissionController::class, 'store'])->middleware('permission:permission.create');
        Route::get('permissions/{permission}', [PermissionController::class, 'show'])->middleware('permission:permission.read,permission.update');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])->middleware('permission:permission.update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->middleware('permission:permission.delete');
    });
});

Route::view('/{any?}', 'app')->where('any', '(?!api(?:/|$)).*');
