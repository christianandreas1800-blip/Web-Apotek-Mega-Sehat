<?php

use App\Http\Controllers\Account\UserController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
    Route::view('/daftar/terkirim', 'auth.register-success')->name('register.done');
    Route::get('/lupa-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendForgot'])->name('password.email');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [AuthController::class, 'profile'])->name('profile.show');
    Route::put('/profil', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profil/password', [AuthController::class, 'changePassword'])->name('profile.password');

    // Manajemen pengguna
    Route::middleware('module:users')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/tambah', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/pengguna/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');
        Route::post('/pengguna/{user}/setujui', [UserController::class, 'approve'])->name('users.approve');
        Route::get('/pengguna/{user}/hak-akses', [UserController::class, 'permissions'])->name('users.permissions');
        Route::put('/pengguna/{user}/hak-akses', [UserController::class, 'updatePermissions'])->name('users.permissions.update');
    });

    // REST API pengguna menggunakan sesi login yang sama
    Route::prefix('api')->name('api.')->middleware('module:users')->group(function () {
        Route::get('/pengguna', [UserApiController::class, 'index'])->name('users.index');
        Route::get('/pengguna/{user}', [UserApiController::class, 'show'])->name('users.show');
    });

    // Route milik anggota lain
    require __DIR__.'/master.php';
    require __DIR__.'/inventory.php';
    require __DIR__.'/insight.php';

    // // Placeholder dashboard
    // if (! Route::has('dashboard')) {
    //     Route::view('/dashboard', 'placeholder')->name('dashboard');
    // }
});